<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Restaurant;
use App\Services\ActivityLogService;
use App\Services\PlanVisibilityService;
use App\Services\SubscriptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SubscriptionController extends Controller
{
  public function index(Request $request, SubscriptionService $subscriptions)
  {
    $subscriptions->syncExpiredStatuses();

    $statusFilter = $request->query('status', '');
    $planFilter = (int) $request->query('plan_id', 0);
    $search = trim((string) $request->query('q', ''));

    $query = Subscription::query()->with(['restaurant', 'plan'])->orderByDesc('id');

    if ($statusFilter !== '') {
      $query->where('status', $statusFilter);
    }
    if ($planFilter > 0) {
      $query->where('plan_id', $planFilter);
    }
    if ($search !== '') {
      $query->whereHas('restaurant', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"));
    }

    $statusCounts = Subscription::query()
      ->selectRaw('status, COUNT(*) as count')
      ->groupBy('status')
      ->pluck('count', 'status')
      ->all();

    $restaurantsWithoutSubscription = Restaurant::query()
      ->whereDoesntHave('subscriptions')
      ->orderBy('name')
      ->get(['id', 'name', 'slug']);

    return view('admin.subscriptions.index', [
      'subscriptions' => $query->paginate(25)->withQueryString(),
      'plans' => SubscriptionPlan::orderBy('display_order')->get(),
      'statusFilter' => $statusFilter,
      'planFilter' => $planFilter,
      'search' => $search,
      'statusCounts' => $statusCounts,
      'restaurantsWithoutSubscription' => $restaurantsWithoutSubscription,
    ]);
  }

  public function store(Request $request, SubscriptionService $service, ActivityLogService $activityLog)
  {
    $data = $request->validate([
      'restaurant_id' => 'required|integer|exists:restaurants,id',
      'plan_id' => 'nullable|integer|exists:subscription_plans,id',
      'include_trial' => 'nullable|boolean',
    ]);

    $restaurantId = (int) $data['restaurant_id'];
    if (Subscription::query()->where('restaurant_id', $restaurantId)->exists()) {
      return back()->with('error', 'This restaurant already has a subscription.');
    }

    $includeTrial = $request->boolean('include_trial', true);
    $subscription = $service->assignSubscriptionForRestaurant(
      $restaurantId,
      ! empty($data['plan_id']) ? (int) $data['plan_id'] : null,
      $includeTrial,
    );

    if (! $subscription) {
      return back()->with('error', 'Could not assign a subscription. Add an active subscription plan first.');
    }

    $activityLog->record(
      'admin',
      (int) $request->user('admin')?->id,
      $includeTrial ? 'subscription.trial_assigned' : 'subscription.assigned',
      $restaurantId,
      'subscription',
      (int) $subscription->id,
      null,
      ['plan_id' => (int) $subscription->plan_id, 'status' => $subscription->status],
      $request->ip(),
      $request->userAgent(),
    );

    $planVisibility = app(PlanVisibilityService::class);
    $planVisibility->forgetCache($restaurantId);

    return back()->with('success', $includeTrial ? '7-day trial assigned.' : 'Active subscription assigned.');
  }

  public function update(Request $request, Subscription $subscription, SubscriptionService $service, ActivityLogService $activityLog, PlanVisibilityService $planVisibility)
  {
    $action = $request->input('action', 'update');
    $adminId = (int) $request->user('admin')?->id;
    $restaurantId = (int) $subscription->restaurant_id;

    if ($action === 'update_status') {
      $data = $request->validate([
        'new_status' => 'required|in:trial,active,expired,cancelled,pending',
      ]);
      $newStatus = $data['new_status'];

      if ($newStatus === 'active') {
        return back()->with('error', 'Paid time is only added by recording a payment under Payments → Record Payment.');
      }
      if ($newStatus === 'trial' && $subscription->current_period_end !== null) {
        return back()->with('error', 'This restaurant has had a paid period, so it cannot go back to a trial. Record a payment to renew it.');
      }

      $oldValues = ['status' => $subscription->status, 'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String()];
      $attributes = ['status' => $newStatus];
      if ($newStatus === 'trial' && ! $subscription->trial_ends_at?->isFuture()) {
        // A lapsed trial reopens for the standard extension only.
        $attributes['trial_ends_at'] = now()->addDays(Subscription::TRIAL_EXTENSION_DAYS);
      }
      $this->forceUpdate($subscription, $attributes);

      if ($newStatus === 'cancelled') {
        $service->deactivateSubscription($subscription->id);
      }

      $activityLog->record('admin', $adminId, 'subscription.status_changed', (int) $subscription->restaurant_id, 'subscription', (int) $subscription->id, $oldValues, [
        'status' => $newStatus,
        'trial_ends_at' => $subscription->trial_ends_at?->toIso8601String(),
      ], $request->ip(), $request->userAgent());

      $planVisibility->forgetCache($restaurantId);

      return back()->with('success', 'Subscription status updated.');
    }

    if ($action === 'change_plan') {
      $data = $request->validate([
        'plan_id' => 'required|integer|exists:subscription_plans,id',
        'billing_cycle' => 'required|in:monthly,annual',
      ]);

      $newPlanId = (int) $data['plan_id'];
      $newCycle = $data['billing_cycle'] === 'annual' ? 'annual' : 'monthly';
      $subscription = $subscription->fresh(['plan']);
      $oldPlanId = (int) $subscription->plan_id;
      $oldCycle = $subscription->billing_cycle === 'annual' ? 'annual' : 'monthly';

      if ($oldPlanId === $newPlanId && $oldCycle === $newCycle) {
        return back()->with('error', 'This subscription is already on that plan and billing cycle.');
      }

      $newPlan = SubscriptionPlan::query()->find($newPlanId);
      // Allow keeping/selecting the current plan even if it was later deactivated.
      if (! $newPlan || (! $newPlan->is_active && $newPlanId !== $oldPlanId)) {
        return back()->with('error', 'That plan is not available.');
      }

      $oldOrder = (int) ($subscription->plan?->display_order ?? 0);
      $newOrder = (int) ($newPlan->display_order ?? 0);
      $changeKind = 'plan_change';
      if ($oldPlanId !== $newPlanId) {
        $changeKind = $newOrder > $oldOrder ? 'upgrade' : ($newOrder < $oldOrder ? 'downgrade' : 'plan_change');
      } elseif ($oldCycle !== $newCycle) {
        $changeKind = $newCycle === 'annual' ? 'cycle_upgrade' : 'cycle_downgrade';
      }

      // Pending payments keep their original billing intent; approving them later
      // would overwrite this admin plan change. Force those to be resolved first.
      if (Schema::hasTable('payments')) {
        $pendingPayments = DB::table('payments')
          ->where('restaurant_id', $restaurantId)
          ->where('status', 'pending')
          ->count();
        if ($pendingPayments > 0) {
          return back()->with(
            'error',
            'This restaurant has '.$pendingPayments.' pending payment'.($pendingPayments === 1 ? '' : 's').'. Resolve or reject them under Payments before changing the plan, so a later approval cannot overwrite it.'
          );
        }
      }

      $fromPlanName = (string) ($subscription->plan?->name ?? 'Previous plan');
      $oldValues = [
        'plan_id' => $oldPlanId,
        'billing_cycle' => $oldCycle,
        'status' => $subscription->status,
      ];

      $service->cancelScheduledSubscriptionChange((int) $subscription->id);
      $this->forceUpdate($subscription, [
        'plan_id' => $newPlanId,
        'billing_cycle' => $newCycle,
      ]);

      $activityLog->record(
        'admin',
        $adminId,
        'subscription.plan_changed',
        $restaurantId,
        'subscription',
        (int) $subscription->id,
        $oldValues,
        [
          'plan_id' => $newPlanId,
          'billing_cycle' => $newCycle,
          'change_kind' => $changeKind,
          'from_plan' => $fromPlanName,
          'to_plan' => $newPlan->name,
        ],
        $request->ip(),
        $request->userAgent(),
      );

      $planVisibility->forgetCache($restaurantId);

      $message = match ($changeKind) {
        'upgrade' => 'Subscription upgraded to '.$newPlan->name.' ('.$newCycle.').',
        'downgrade' => 'Subscription downgraded to '.$newPlan->name.' ('.$newCycle.').',
        'cycle_upgrade' => 'Subscription moved to annual billing on '.$newPlan->name.'.',
        'cycle_downgrade' => 'Subscription moved to monthly billing on '.$newPlan->name.'.',
        default => 'Subscription updated to '.$newPlan->name.' ('.$newCycle.').',
      };

      return back()->with('success', $message);
    }

    // Paid time is only added by recording a payment; admins may only nudge trials.
    if ($action === 'extend_period' || $action === 'reset_trial') {
      $sub = $subscription->fresh();
      if (! $sub->isTrialLike()) {
        return back()->with('error', 'Only trials can be extended here. For a paid plan, record the payment under Payments → Record Payment; that renews or changes the subscription.');
      }

      if ($action === 'extend_period') {
        $request->validate(['days' => 'required|integer|in:'.Subscription::TRIAL_EXTENSION_DAYS]);
        $base = $sub->trial_ends_at && $sub->trial_ends_at->isFuture() ? $sub->trial_ends_at : now();
        $newEnd = $base->copy()->addDays(Subscription::TRIAL_EXTENSION_DAYS);
        $message = 'Trial extended by '.Subscription::TRIAL_EXTENSION_DAYS.' days.';
      } else {
        if (! $sub->trialCanBeShortened()) {
          return back()->with('error', 'This trial already ends within '.Subscription::TRIAL_EXTENSION_DAYS.' days. Use "+ '.Subscription::TRIAL_EXTENSION_DAYS.' days" to extend it.');
        }
        $newEnd = now()->addDays(Subscription::TRIAL_EXTENSION_DAYS);
        $message = 'Trial now ends '.Subscription::TRIAL_EXTENSION_DAYS.' days from today ('.$newEnd->format('M j, Y').').';
      }

      $oldValues = ['status' => $sub->status, 'trial_ends_at' => $sub->trial_ends_at?->toIso8601String()];
      $this->forceUpdate($sub, ['status' => 'trial', 'trial_ends_at' => $newEnd]);

      $activityLog->record('admin', $adminId, $action === 'reset_trial' ? 'subscription.trial_reset' : 'subscription.trial_extended', $restaurantId, 'subscription', (int) $subscription->id, $oldValues, [
        'status' => 'trial',
        'trial_ends_at' => $newEnd->toIso8601String(),
      ], $request->ip(), $request->userAgent());

      $planVisibility->forgetCache($restaurantId);

      return back()->with('success', $message);
    }

    return back()->with('error', 'Invalid action.');
  }

  /** @param  array<string, mixed>  $attributes */
  private function forceUpdate(Subscription $subscription, array $attributes): void
  {
    $subscription->forceFill($attributes)->save();
  }
}
