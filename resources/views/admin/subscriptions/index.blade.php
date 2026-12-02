@extends('layouts.admin')
@section('title', 'Subscriptions')
@section('content')
@include('partials.admin.page-header', ['title' => 'Subscriptions Management', 'subtitle' => 'View and manage restaurant subscription status'])

@php
  $totalCount = array_sum($statusCounts);
@endphp

<div class="status-stats">
  <a href="{{ route('admin.subscriptions.index', request()->except('status', 'page')) }}" class="status-stat {{ $statusFilter === '' ? 'active' : '' }}">
    <div class="status-stat-icon all">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" /></svg>
    </div>
    <div class="status-stat-info">
      <span class="status-stat-count">{{ $totalCount }}</span>
      <span class="status-stat-label">All</span>
    </div>
  </a>
  @foreach(['trial' => 'trial', 'active' => 'active-status', 'expired' => 'expired', 'cancelled' => 'cancelled', 'pending' => 'pending'] as $st => $iconClass)
    <a href="{{ route('admin.subscriptions.index', array_merge(request()->except('page'), ['status' => $st])) }}" class="status-stat {{ $statusFilter === $st ? 'active' : '' }}">
      <div class="status-stat-icon {{ $iconClass }}">
        @if($st === 'trial')
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        @elseif($st === 'active')
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        @elseif($st === 'expired')
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
        @else
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
        @endif
      </div>
      <div class="status-stat-info">
        <span class="status-stat-count">{{ $statusCounts[$st] ?? 0 }}</span>
        <span class="status-stat-label">{{ ucfirst($st) }}</span>
      </div>
    </a>
  @endforeach
</div>

<form method="get" class="filters-bar">
  @if($statusFilter)<input type="hidden" name="status" value="{{ $statusFilter }}">@endif
  @if($planFilter)<input type="hidden" name="plan_id" value="{{ $planFilter }}">@endif
  <div class="search-box"><input type="text" name="q" value="{{ $search }}" placeholder="Search by restaurant name..."></div>
  <button type="submit" class="btn-search">Search</button>
  @if($search || $statusFilter || $planFilter)
    <a href="{{ route('admin.subscriptions.index') }}" class="btn-clear">Clear</a>
  @endif
</form>

@if($restaurantsWithoutSubscription->isNotEmpty())
  <h2 style="font-size:1.125rem;font-weight:600;color:#111827;margin:0 0 12px;">Restaurants with no subscription</h2>
  <div class="admin-list-card" style="margin-bottom:24px;">
    <div class="table-card">
      <table class="subscriptions-table">
        <thead>
          <tr><th>Restaurant</th><th>Plan</th><th>Status</th><th>Billing</th><th>Period</th><th>Actions</th></tr>
        </thead>
        <tbody>
        @foreach($restaurantsWithoutSubscription as $restaurant)
          <tr>
            <td>
              <div class="restaurant-info">
                <span class="restaurant-name">{{ $restaurant->name }}</span>
                <span class="restaurant-slug">{{ $restaurant->slug }}</span>
              </div>
            </td>
            <td><span class="plan-badge">—</span></td>
            <td><span class="status-badge status-pending">None</span></td>
            <td>
              <div class="billing-info">
                <div class="billing-cycle">—</div>
              </div>
            </td>
            <td>
              <div class="date-info">
                <span class="date-label">Period:</span><br>N/A
              </div>
            </td>
            <td>
              @php
                $assignItems = [['type' => 'title', 'label' => 'Assign 7-day trial']];
                foreach ($plans as $plan) {
                  $assignItems[] = [
                    'type' => 'form',
                    'label' => $plan->name,
                    'action' => route('admin.subscriptions.store'),
                    'hidden' => [
                      'restaurant_id' => $restaurant->id,
                      'plan_id' => $plan->id,
                      'include_trial' => 1,
                    ],
                    'confirm' => 'Start a 7-day '.$plan->name.' trial for '.$restaurant->name.'?',
                  ];
                }
                $assignItems[] = ['type' => 'divider'];
                $assignItems[] = ['type' => 'title', 'label' => 'Assign active plan'];
                foreach ($plans as $plan) {
                  $assignItems[] = [
                    'type' => 'form',
                    'label' => $plan->name,
                    'action' => route('admin.subscriptions.store'),
                    'hidden' => [
                      'restaurant_id' => $restaurant->id,
                      'plan_id' => $plan->id,
                      'include_trial' => 0,
                    ],
                    'confirm' => 'Assign an active '.$plan->name.' subscription to '.$restaurant->name.'?',
                  ];
                }
                $assignItems[] = ['type' => 'divider'];
                $assignItems[] = [
                  'type' => 'form',
                  'label' => 'Login as Manager',
                  'action' => route('admin.restaurants.impersonate', $restaurant),
                ];
                $assignItems[] = ['label' => 'View Restaurant', 'url' => route('admin.restaurants.show', $restaurant)];
              @endphp
              @include('partials.admin.actions-dropdown', ['items' => $assignItems])
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </div>
  <h2 style="font-size:1.125rem;font-weight:600;color:#111827;margin:0 0 12px;">All subscriptions</h2>
@endif

<div class="admin-list-card">
  <div class="table-card">
    @if($subscriptions->isEmpty())
      <div class="empty-state" style="padding:40px;text-align:center;color:#6b7280">No subscriptions found.</div>
    @else
      <table class="subscriptions-table">
        <thead>
          <tr><th>Restaurant</th><th>Plan</th><th>Status</th><th>Billing</th><th>Period</th><th>Actions</th></tr>
        </thead>
        <tbody>
        @foreach($subscriptions as $s)
          @php
            $price = ($s->billing_cycle === 'annual') ? ($s->plan->annual_price ?? 0) : ($s->plan->monthly_price ?? 0);
            $periodEnd = $s->current_period_end?->format('M j, Y') ?? 'N/A';
            $trialEnd = $s->trial_ends_at?->format('M j, Y') ?? 'N/A';
          @endphp
          <tr>
            <td>
              <div class="restaurant-info">
                <span class="restaurant-name">{{ $s->restaurant->name ?? $s->restaurant_id }}</span>
                <span class="restaurant-slug">{{ $s->restaurant->slug ?? '' }}</span>
              </div>
            </td>
            <td><span class="plan-badge">{{ $s->plan->name ?? $s->plan_id }}</span></td>
            <td><span class="status-badge status-{{ $s->status }}">{{ ucfirst($s->status) }}</span></td>
            <td>
              <div class="billing-info">
                <div class="billing-cycle">{{ ucfirst($s->billing_cycle ?? 'monthly') }}</div>
                <div class="billing-price">₦{{ number_format((float) $price, 0) }}</div>
              </div>
            </td>
            <td>
              <div class="date-info">
                @if($s->status === 'trial')
                  <span class="date-label">Trial ends:</span><br>{{ $trialEnd }}
                @elseif($s->status === 'expired')
                  <span class="date-label">Ended:</span><br>{{ $s->current_period_end ? $periodEnd : ($s->trial_ends_at ? $trialEnd : 'N/A') }}
                @else
                  <span class="date-label">Renews:</span><br>{{ $periodEnd }}
                @endif
              </div>
            </td>
            <td>
              @php
                $subItems = [['type' => 'title', 'label' => 'Change Status']];
                // "Active" is reached only by recording a payment; "Trial" only before any paid period.
                foreach (['trial', 'expired', 'cancelled', 'pending'] as $st) {
                  if ($st === 'trial' && $s->current_period_end) {
                    continue;
                  }
                  if ($st !== $s->status) {
                    $subItems[] = [
                      'type' => 'form',
                      'label' => 'Set to '.ucfirst($st),
                      'action' => route('admin.subscriptions.update', $s),
                      'method' => 'PATCH',
                      'hidden' => ['action' => 'update_status', 'new_status' => $st],
                    ];
                  }
                }
                if ($s->isTrialLike()) {
                  $trialDays = \App\Models\Subscription::TRIAL_EXTENSION_DAYS;
                  $subItems[] = ['type' => 'divider'];
                  $subItems[] = ['type' => 'title', 'label' => 'Trial'];
                  $subItems[] = [
                    'type' => 'form',
                    'label' => '+ '.$trialDays.' days',
                    'action' => route('admin.subscriptions.update', $s),
                    'method' => 'PATCH',
                    'hidden' => ['action' => 'extend_period', 'days' => $trialDays],
                  ];
                  if ($s->trialCanBeShortened()) {
                    $subItems[] = [
                      'type' => 'form',
                      'label' => 'Shorten to end '.$trialDays.' days from today',
                      'action' => route('admin.subscriptions.update', $s),
                      'method' => 'PATCH',
                      'hidden' => ['action' => 'reset_trial'],
                    ];
                  }
                }
                $subItems[] = ['type' => 'divider'];
                $subItems[] = ['type' => 'title', 'label' => 'Plan'];
                $subItems[] = [
                  'type' => 'button',
                  'label' => 'Upgrade / Downgrade Plan',
                  'onclick' => 'openChangePlanModal('.((int) $s->id).', '.((int) $s->plan_id).', '.json_encode($s->billing_cycle === 'annual' ? 'annual' : 'monthly').', '.json_encode($s->restaurant->name ?? 'Restaurant').', '.json_encode($s->plan?->name ?? 'Current plan').', '.((int) ($s->plan?->display_order ?? 0)).')',
                ];
                if ($s->restaurant) {
                  $subItems[] = [
                    'label' => 'Record Payment (renew)',
                    'url' => route('admin.payments.index', ['manual' => 1, 'restaurant_id' => $s->restaurant_id]),
                  ];
                  $subItems[] = [
                    'type' => 'form',
                    'label' => 'Login as Manager',
                    'action' => route('admin.restaurants.impersonate', $s->restaurant),
                  ];
                  $subItems[] = ['label' => 'View Restaurant', 'url' => route('admin.restaurants.show', $s->restaurant)];
                  $subItems[] = ['label' => 'View Payments', 'url' => route('admin.payments.index', ['restaurant_id' => $s->restaurant_id])];
                }
              @endphp
              @include('partials.admin.actions-dropdown', ['items' => $subItems])
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    @endif
  </div>
  @if($subscriptions->hasPages())
    {{ $subscriptions->links() }}
  @endif
</div>

<div class="modal-overlay" id="changePlanModal" aria-hidden="true">
  <div class="modal-box" role="dialog" aria-modal="true" aria-labelledby="changePlanTitle">
    <div class="modal-header">
      <h3 class="modal-title" id="changePlanTitle">Upgrade / Downgrade Plan</h3>
      <button type="button" class="modal-close" onclick="closeChangePlanModal()" aria-label="Close">&times;</button>
    </div>
    <form method="post" id="changePlanForm" action="">
      @csrf
      @method('PATCH')
      <input type="hidden" name="action" value="change_plan">
      <div class="modal-body">
        <p class="change-plan-context" id="changePlanContext">Select a new plan for this restaurant.</p>
        <div class="form-group">
          <label class="form-label" for="change_plan_id">Plan</label>
          <select id="change_plan_id" name="plan_id" class="form-select" required>
            <option value="">Select plan</option>
            @foreach($plans as $plan)
              @if($plan->is_active)
                <option value="{{ $plan->id }}" data-order="{{ (int) $plan->display_order }}">{{ $plan->name }}</option>
              @endif
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="change_billing_cycle">Billing cycle</label>
          <select id="change_billing_cycle" name="billing_cycle" class="form-select" required>
            <option value="monthly">Monthly</option>
            <option value="annual">Annual</option>
          </select>
        </div>
        <p class="change-plan-note" id="changePlanNote">This applies immediately and does not record a payment. Use Record Payment if you need to renew paid time.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeChangePlanModal()">Cancel</button>
        <button type="submit" class="btn btn-primary" id="changePlanSubmit">Save Plan Change</button>
      </div>
    </form>
  </div>
</div>
@endsection
@push('head')
<link rel="stylesheet" href="{{ asset('legacy/css/pages/admin-subscriptions.css') }}">
<style>
.modal-overlay{display:none;position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.45);align-items:center;justify-content:center;padding:16px}
.modal-overlay.active{display:flex}
.modal-box{width:100%;max-width:440px;background:#fff;border-radius:12px;box-shadow:0 20px 50px rgba(15,23,42,.2);overflow:hidden}
.modal-header{display:flex;align-items:center;justify-content:space-between;padding:16px 18px;border-bottom:1px solid #e5e7eb}
.modal-title{margin:0;font-size:1.05rem;font-weight:700}
.modal-close{border:0;background:transparent;font-size:1.5rem;line-height:1;cursor:pointer;color:#6b7280}
.modal-body{padding:18px}
.modal-footer{display:flex;justify-content:flex-end;gap:8px;padding:14px 18px;border-top:1px solid #e5e7eb}
.change-plan-context{margin:0 0 14px;font-size:.9rem;color:#374151}
.change-plan-note{margin:8px 0 0;font-size:.8rem;color:#6b7280;line-height:1.4}
.form-group{margin-bottom:14px}
.form-label{display:block;margin-bottom:6px;font-size:.85rem;font-weight:600;color:#111827}
.form-select{width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;background:#fff}
</style>
@endpush
@push('scripts')
<script>
(function () {
  const modal = document.getElementById('changePlanModal');
  const form = document.getElementById('changePlanForm');
  const planSelect = document.getElementById('change_plan_id');
  const cycleSelect = document.getElementById('change_billing_cycle');
  const context = document.getElementById('changePlanContext');
  const note = document.getElementById('changePlanNote');
  const submitBtn = document.getElementById('changePlanSubmit');
  const updateUrlTemplate = @json(route('admin.subscriptions.update', ['subscription' => 0]));
  let currentPlanId = null;
  let currentCycle = 'monthly';
  let currentPlanOrder = null;
  let currentPlanLabel = 'Current plan';

  function ensureCurrentPlanOption(planId, planName, planOrderValue) {
    let option = planSelect.querySelector('option[value="' + String(planId) + '"]');
    if (option) {
      return option;
    }
    option = document.createElement('option');
    option.value = String(planId);
    option.textContent = (planName || 'Current plan') + ' (current)';
    option.setAttribute('data-order', String(planOrderValue || 0));
    option.setAttribute('data-ephemeral', '1');
    planSelect.appendChild(option);
    return option;
  }

  function clearEphemeralPlanOptions() {
    planSelect.querySelectorAll('option[data-ephemeral="1"]').forEach(function (option) {
      option.remove();
    });
  }

  function planOrder(planId) {
    const option = planSelect.querySelector('option[value="' + String(planId) + '"]');
    return option ? Number(option.getAttribute('data-order') || 0) : 0;
  }

  function refreshNote() {
    const nextPlanId = Number(planSelect.value || 0);
    const nextCycle = cycleSelect.value;
    if (!nextPlanId) {
      note.textContent = 'This applies immediately and does not record a payment. Use Record Payment if you need to renew paid time.';
      submitBtn.textContent = 'Save Plan Change';
      submitBtn.disabled = true;
      return;
    }
    if (nextPlanId === Number(currentPlanId) && nextCycle === currentCycle) {
      note.textContent = 'Choose a different plan or billing cycle.';
      submitBtn.textContent = 'Save Plan Change';
      submitBtn.disabled = true;
      return;
    }
    const nextOrder = planOrder(nextPlanId);
    let kind = 'Plan change';
    if (nextPlanId !== Number(currentPlanId)) {
      kind = nextOrder > currentPlanOrder ? 'Upgrade' : (nextOrder < currentPlanOrder ? 'Downgrade' : 'Plan change');
    } else if (nextCycle !== currentCycle) {
      kind = nextCycle === 'annual' ? 'Move to annual' : 'Move to monthly';
    }
    note.textContent = kind + ' applies immediately. Paid period dates stay the same. Use Record Payment only when you need to renew paid time.';
    submitBtn.textContent = kind === 'Upgrade' || kind === 'Downgrade' ? kind + ' Plan' : 'Save Plan Change';
    submitBtn.disabled = false;
  }

  window.openChangePlanModal = function (subscriptionId, planId, billingCycle, restaurantName, planName, planOrderValue) {
    if (!modal || !form) return;
    clearEphemeralPlanOptions();
    currentPlanId = Number(planId);
    currentCycle = billingCycle === 'annual' ? 'annual' : 'monthly';
    currentPlanLabel = planName || 'Current plan';
    currentPlanOrder = Number(planOrderValue || 0);
    ensureCurrentPlanOption(currentPlanId, currentPlanLabel, currentPlanOrder);
    if (!currentPlanOrder) {
      currentPlanOrder = planOrder(currentPlanId);
    }
    form.action = updateUrlTemplate.replace(/\/0(\/?$)/, '/' + subscriptionId + '$1');
    planSelect.value = String(planId);
    cycleSelect.value = currentCycle;
    context.textContent = (restaurantName || 'Restaurant') + ' is currently on ' + currentPlanLabel + ' (' + currentCycle + ').';
    refreshNote();
    modal.classList.add('active');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  };

  window.closeChangePlanModal = function () {
    if (!modal) return;
    clearEphemeralPlanOptions();
    modal.classList.remove('active');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  };

  planSelect.addEventListener('change', refreshNote);
  cycleSelect.addEventListener('change', refreshNote);
  modal.addEventListener('click', function (event) {
    if (event.target === modal) closeChangePlanModal();
  });
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && modal.classList.contains('active')) closeChangePlanModal();
  });
})();
</script>
@endpush
