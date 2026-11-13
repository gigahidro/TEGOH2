<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use App\Providers\Filament\AdminPanelProvider;
use Filament\Facades\Filament;
use Filament\Panel;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsersTableTest extends TestCase
{
    use RefreshDatabase;

    protected Table $table;

    protected function setUp(): void
    {
        parent::setUp();

        $panel = (new AdminPanelProvider($this->app))->panel(new Panel());
        Filament::registerPanel($panel);
        Filament::setCurrentPanel($panel);

        $list = app(ListUsers::class);
        $table = Table::make($list);
        $this->table = UsersTable::configure($table);
    }

    public function test_users_table_has_expected_columns(): void
    {
        $columns = $this->table->getColumns();

        $this->assertArrayHasKey('name', $columns);
        $this->assertArrayHasKey('email', $columns);
        $this->assertArrayHasKey('phone', $columns);
        $this->assertArrayHasKey('role', $columns);
        $this->assertArrayHasKey('status', $columns);
        $this->assertArrayHasKey('wallet_balance', $columns);

        $nameColumn = $columns['name'];
        $this->assertTrue($nameColumn->isSearchable());

        $emailColumn = $columns['email'];
        $this->assertTrue($emailColumn->isSearchable());

        $phoneColumn = $columns['phone'];
        $this->assertTrue($phoneColumn->isSearchable());

        $roleColumn = $columns['role'];
        $this->assertTrue($roleColumn->isSearchable());
        $this->assertTrue($roleColumn->isBadge());
    }

    public function test_users_table_has_role_and_status_filters(): void
    {
        $filters = $this->table->getFilters();

        $this->assertArrayHasKey('role', $filters);
        $this->assertInstanceOf(SelectFilter::class, $filters['role']);

        $roleOptions = $filters['role']->getOptions();
        $this->assertArrayHasKey('STUDENT', $roleOptions);
        $this->assertArrayHasKey('TUTOR', $roleOptions);
        $this->assertArrayHasKey('ADMIN', $roleOptions);

        $this->assertArrayHasKey('status', $filters);
        $this->assertInstanceOf(SelectFilter::class, $filters['status']);
    }

    public function test_users_table_has_delete_and_edit_record_actions(): void
    {
        $actions = $this->table->getRecordActions();

        $actionNames = array_map(fn ($action) => $action->getName(), $actions);
        $this->assertContains('edit', $actionNames);
        $this->assertContains('delete', $actionNames);
    }

    public function test_users_table_has_delete_bulk_action(): void
    {
        $toolbarActions = $this->table->getToolbarActions();

        $this->assertNotEmpty($toolbarActions);
    }

    public function test_delete_action_visibility_for_self_vs_other_users(): void
    {
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $otherUser = User::factory()->create(['role' => 'STUDENT']);

        $this->actingAs($admin);

        $actions = $this->table->getRecordActions();
        $deleteAction = null;
        foreach ($actions as $action) {
            if ($action->getName() === 'delete') {
                $deleteAction = $action;
                break;
            }
        }

        $this->assertNotNull($deleteAction);

        // Delete action should be hidden (not visible) for the currently authenticated admin
        $deleteAction->record($admin);
        $this->assertFalse($deleteAction->isVisible());

        // Delete action should be visible for other users
        $deleteAction->record($otherUser);
        $this->assertTrue($deleteAction->isVisible());
    }
}
