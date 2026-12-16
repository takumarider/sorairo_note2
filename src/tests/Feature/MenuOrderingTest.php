<?php

namespace Tests\Feature;

use App\Filament\Resources\MenuResource\Pages\ListMenus;
use App\Filament\Resources\SlotResource\Pages\ManageSlotCalendar;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MenuOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_public_zero_price_and_duration_other_menu_is_hidden_from_menu_management(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $placeholder = Menu::factory()->create([
            'name' => 'その他', 'is_active' => false, 'price' => 0, 'duration' => 0,
        ]);
        $manualOther = Menu::factory()->create([
            'name' => 'その他', 'is_active' => false, 'price' => 1000, 'duration' => 0,
        ]);
        $activeOther = Menu::factory()->create([
            'name' => 'その他', 'is_active' => true, 'price' => 0, 'duration' => 0,
        ]);
        $timedOther = Menu::factory()->create([
            'name' => 'その他', 'is_active' => false, 'price' => 0, 'duration' => 30,
        ]);
        $differentMenu = Menu::factory()->create([
            'name' => '別メニュー', 'is_active' => false, 'price' => 0, 'duration' => 0,
        ]);

        Livewire::actingAs($admin)
            ->test(ListMenus::class)
            ->assertCanSeeTableRecords([$manualOther, $activeOther, $timedOther, $differentMenu])
            ->assertCanNotSeeTableRecords([$placeholder]);

        $this->actingAs($admin)->get("/admin/menus/{$placeholder->id}/edit")->assertNotFound();

        Livewire::actingAs($admin)
            ->test(ManageSlotCalendar::class)
            ->assertSet('data.menu_id', $manualOther->id);
    }

    public function test_menu_index_orders_by_type_then_sort_order(): void
    {
        $user = User::factory()->create();

        Menu::factory()->create([
            'name' => '通常メニューB',
            'is_event' => false,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        Menu::factory()->create([
            'name' => '通常メニューA',
            'is_event' => false,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Menu::factory()->create([
            'name' => 'イベントB',
            'is_event' => true,
            'sort_order' => 2,
            'duration' => 0,
            'is_active' => true,
        ]);

        Menu::factory()->create([
            'name' => 'イベントA',
            'is_event' => true,
            'sort_order' => 1,
            'duration' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('menus.index'));

        $response->assertOk();
        $response->assertSeeInOrder([
            '通常メニューA',
            '通常メニューB',
            'イベントA',
            'イベントB',
        ]);
    }

    public function test_sort_order_is_assigned_separately_for_treatments_and_events(): void
    {
        $firstTreatment = Menu::factory()->create([
            'is_event' => false,
            'sort_order' => null,
        ]);

        $secondTreatment = Menu::factory()->create([
            'is_event' => false,
            'sort_order' => null,
        ]);

        $firstEvent = Menu::factory()->create([
            'is_event' => true,
            'sort_order' => null,
            'duration' => 0,
        ]);

        $secondEvent = Menu::factory()->create([
            'is_event' => true,
            'sort_order' => null,
            'duration' => 0,
        ]);

        $this->assertSame(1, $firstTreatment->fresh()->sort_order);
        $this->assertSame(2, $secondTreatment->fresh()->sort_order);
        $this->assertSame(1, $firstEvent->fresh()->sort_order);
        $this->assertSame(2, $secondEvent->fresh()->sort_order);
    }
}
