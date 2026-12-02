<?php

namespace App\View\Composers;

use App\Models\Restaurant;
use App\Services\BankTransferService;
use App\Services\ManagerFeatureAccess;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ManagerLayoutComposer
{
    public function __construct(private ManagerFeatureAccess $features) {}

    public function compose(View $view): void
    {
        $manager = Auth::guard('manager')->user();
        $restaurantId = (int) request()->attributes->get('restaurant_id', $manager?->restaurant_id ?? 0);
        $restaurant = $restaurantId ? Restaurant::find($restaurantId) : null;

        $uploadUrl = rtrim(config('resmenu.canonical_upload_url') ?: config('resmenu.upload_url'), '/');
        $logoUrl = ($restaurant && $restaurant->logo)
            ? $uploadUrl.'/logos/'.rawurlencode($restaurant->logo)
            : null;

        $username = $manager?->username ?? 'Manager';
        $initials = strtoupper(substr($username, 0, 2));

        $showOrders = $restaurantId > 0 && $this->features->foodOrderingUsable($restaurantId);
        $showReservations = $restaurantId > 0 && $this->features->tableReservationsUsable($restaurantId);
        $showPaymentSettings = $restaurantId > 0 && (
            $this->features->planHasFoodOrdering($restaurantId)
            || $this->features->planHasTableReservations($restaurantId)
        );

        $pendingTransfers = ($showOrders || $showReservations)
            ? app(BankTransferService::class)->countAwaitingApproval($restaurantId)
            : null;

        $view->with([
            'layoutRestaurant' => $restaurant,
            'layoutLogoUrl' => $logoUrl,
            'layoutUsername' => $username,
            'layoutUserInitials' => $initials,
            'layoutNavItems' => $this->buildNavItems($showOrders, $showReservations, $showPaymentSettings, $pendingTransfers),
            'layoutPageTitle' => $view->getData()['pageTitle'] ?? $view->getData()['title'] ?? 'Manager',
        ]);
    }

    /**
     * Top-level items may be links or groups with children.
     *
     * @param  int|null  $pendingTransfers  null hides Bank Transfers (no orders or reservations).
     * @return list<array<string, mixed>>
     */
    private function buildNavItems(bool $showOrders, bool $showReservations, bool $showPaymentSettings, ?int $pendingTransfers): array
    {
        $items = [
            [
                'id' => 'dashboard',
                'name' => 'Dashboard',
                'href' => route('manager.dashboard'),
                'icon' => 'M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125.504 1.125-1.125V9.75M8.25 21h8.25',
            ],
            [
                'id' => 'menu',
                'name' => 'Menu',
                'icon' => 'M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25',
                'children' => [
                    [
                        'id' => 'menu-items',
                        'name' => 'Menu Items',
                        'href' => route('manager.menu-items.index'),
                        'icon' => 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5',
                    ],
                    [
                        'id' => 'categories',
                        'name' => 'Categories',
                        'href' => route('manager.categories.index'),
                        'icon' => 'M2.25 12.75V12A2.25 2.25 0 014.5 9.75h15A2.25 2.25 0 0121.75 12v.75m-18 0A2.25 2.25 0 004.5 15h15a2.25 2.25 0 002.25-2.25m-18 0v-3.375c0-.621.504-1.125 1.125-1.125H9.75v.375c0 .621.504 1.125 1.125 1.125h2.25c.621 0 1.125-.504 1.125-1.125V9.75h5.25c.621 0 1.125.504 1.125 1.125v3.375m-18 0v3.375c0 .621.504 1.125 1.125 1.125h15.75c.621 0 1.125-.504 1.125-1.125v-3.375',
                    ],
                    [
                        'id' => 'sections',
                        'name' => 'Sections',
                        'href' => route('manager.sections.index'),
                        'icon' => 'M9 4.5v15m6-15v15m-10.875 0h15.75c.621 0 1.125-.504 1.125-1.125V5.625c0-.621-.504-1.125-1.125-1.125H4.125C3.504 4.5 3 5.004 3 5.625v12.75c0 .621.504 1.125 1.125 1.125z',
                    ],
                ],
            ],
        ];

        $operations = [];
        if ($showOrders) {
            $operations[] = [
                'id' => 'orders',
                'name' => 'Orders',
                'href' => route('manager.orders.index'),
                'icon' => 'M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z',
            ];
        }
        if ($pendingTransfers !== null) {
            $operations[] = [
                'id' => 'bank-transfers',
                'name' => 'Bank Transfers',
                'href' => route('manager.bank-transfers.index'),
                'badge' => $pendingTransfers,
                'icon' => 'M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z',
            ];
        }
        if ($showReservations) {
            $operations[] = [
                'id' => 'reservations',
                'name' => 'Reservations',
                'href' => route('manager.reservations.index'),
                'icon' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5',
            ];
            $operations[] = [
                'id' => 'table-inventory',
                'name' => 'Table inventory',
                'href' => route('manager.table-inventory.index'),
                'icon' => 'M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125m-17.25 0h7.5m-7.5 0c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125M12 10.875v-1.5m0 1.5c0 .621-.504 1.125-1.125 1.125M12 10.875c0 .621.504 1.125 1.125 1.125m-2.25 0h3.75',
            ];
        }

        if ($operations !== []) {
            $badgeTotal = 0;
            foreach ($operations as $child) {
                $badgeTotal += (int) ($child['badge'] ?? 0);
            }

            $items[] = [
                'id' => 'operations',
                'name' => 'Operations',
                'icon' => 'M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 003.75-.615A2.993 2.993 0 009.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 002.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 003.75.614m-16.5 0a3.004 3.004 0 01-.621-4.72l1.189-1.19A1.5 1.5 0 015.378 3h13.243a1.5 1.5 0 011.06.44l1.19 1.189a3 3 0 01-.621 4.72M6.75 18h3.75a.75.75 0 00.75-.75V13.5a.75.75 0 00-.75-.75H6.75a.75.75 0 00-.75.75v3.75c0 .414.336.75.75.75z',
                'badge' => $badgeTotal > 0 ? $badgeTotal : null,
                'children' => $operations,
            ];
        }

        $items[] = [
            'id' => 'qr-code',
            'name' => 'QR Code',
            'href' => route('manager.qr.code'),
            'icon' => 'M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 013.75 9.375v-4.5zM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 01-1.125-1.125v-4.5zM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0113.5 9.375v-4.5zM13.5 17.25h1.5v1.5h-1.5v-1.5zm3 0h1.5v1.5h-1.5v-1.5zm-3-3h1.5v1.5h-1.5v-1.5zm3 0h1.5v1.5h-1.5v-1.5zm3-3h1.5v1.5h-1.5v-1.5zm0 3h1.5v1.5h-1.5v-1.5zm0 3h1.5v1.5h-1.5v-1.5z',
        ];
        $items[] = [
            'id' => 'customization',
            'name' => 'Menu Designs',
            'href' => route('manager.customization'),
            'icon' => 'M9.53 16.122a3 3 0 00-5.78 1.128 2.25 2.25 0 01-2.4 2.245 4.5 4.5 0 008.4-2.245c0-.399-.078-.78-.22-1.128zm0 0a15.998 15.998 0 003.388-1.62m-5.043-.025a15.994 15.994 0 011.622-3.395m3.42 3.42a15.995 15.995 0 004.764-4.648l3.876-5.814a1.151 1.151 0 00-1.597-1.597L14.146 6.32a15.996 15.996 0 00-4.649 4.763m3.42 3.42a6.776 6.776 0 00-3.42-3.42',
        ];
        $items[] = [
            'id' => 'billing',
            'name' => 'Billing',
            'href' => route('manager.billing.index'),
            'icon' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z',
        ];

        if ($showPaymentSettings) {
            $items[] = [
                'id' => 'payment-settings',
                'name' => 'Payment Settings',
                'href' => route('manager.billing.payment-settings'),
                'icon' => 'M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            ];
        }

        $items[] = [
            'id' => 'settings',
            'name' => 'Settings',
            'href' => route('manager.settings.edit'),
            'icon' => 'M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
        ];

        return $items;
    }
}
