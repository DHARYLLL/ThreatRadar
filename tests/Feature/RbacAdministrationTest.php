<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\ThreatCategory;
use App\Models\ThreatFinding;
use App\Models\UrlScan;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'database.default' => 'pgsql',
        'database.connections.pgsql.database' => 'IT23',
    ]);
    DB::purge('pgsql');
    DB::beginTransaction();

    $this->seed([
        RoleSeeder::class,
        PermissionSeeder::class,
        RolePermissionSeeder::class,
    ]);
});

afterEach(function () {
    DB::rollBack();
});

test('deactivated users cannot sign in and active sessions are terminated when deactivated', function () {
    $inactiveUser = User::factory()->inactive()->withRole('security_analyst')->create();

    $this->post(route('login.store'), [
        'email' => $inactiveUser->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();

    // Active user loses access immediately if deactivated mid-session
    $activeUser = User::factory()->withRole('security_analyst')->create();
    $this->actingAs($activeUser)->get(route('dashboard'))->assertOk();

    $activeUser->is_active = false;
    $activeUser->save();

    $this->actingAs($activeUser)->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('self-registration assigns read-only manager role and ignores privileged role inputs', function () {
    $adminRole = Role::where('name', 'administrator')->firstOrFail();

    $response = $this->post(route('register.store'), [
        'name' => 'Self Registered Operator',
        'email' => 'new-operator-'.uniqid().'@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'administrator',
        'role_ids' => [$adminRole->id],
        'is_active' => false,
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticated();

    /** @var User $created */
    $created = auth()->user();
    expect($created->is_active)->toBeTrue()
        ->and($created->hasRole('manager'))->toBeTrue()
        ->and($created->hasRole('administrator'))->toBeFalse();
});

test('backend routes enforce module permissions per role', function () {
    $seedActor = User::factory()->create();
    $category = ThreatCategory::firstOrCreate(['name' => 'Phishing'], ['description' => 'Phishing']);

    $finding = ThreatFinding::create([
        'threat_category_id' => $category->id,
        'created_by' => $seedActor->id,
        'title' => 'Suspicious Phishing Portal',
        'description' => 'Deceptive login portal',
        'severity' => 'high',
        'status' => 'new',
        'detected_at' => now(),
    ]);

    $scan = UrlScan::create([
        'scan_number' => 'SCN-RBAC-'.uniqid(),
        'submitted_by_user_id' => $seedActor->id,
        'submitted_url' => 'https://phish.example.test',
        'normalized_url' => 'https://phish.example.test/',
        'domain' => 'phish.example.test',
        'status' => 'completed',
        'verdict' => 'high',
        'risk_score' => 70.0,
        'findings_count' => 1,
        'completed_at' => now(),
    ]);

    $groupId = DB::table('correlation_groups')->insertGetId([
        'group_number' => 'CG-RBAC-'.uniqid(),
        'created_by' => $seedActor->id,
        'name' => 'RBAC Test Group',
        'status' => 'proposed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $incidentId = DB::table('incidents')->insertGetId([
        'incident_number' => 'INC-RBAC-'.uniqid(),
        'created_by' => $seedActor->id,
        'title' => 'RBAC Incident',
        'description' => 'Testing responder permissions',
        'severity' => 'high',
        'status' => 'open',
        'detected_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // 1. Manager: read-only SOC visibility, no writes or admin access
    $manager = User::factory()->withRole('manager')->create();
    $this->actingAs($manager)->get(route('dashboard'))->assertOk();
    $this->actingAs($manager)->get(route('scans.index'))->assertOk();
    $this->actingAs($manager)->get(route('threats.findings.index'))->assertOk();
    $this->actingAs($manager)->get(route('operations.incidents.index'))->assertOk();
    $this->actingAs($manager)->get(route('operations.assets.index'))->assertOk();

    $this->actingAs($manager)->post(route('scans.store'), ['url' => 'https://example.com'])->assertForbidden();
    $this->actingAs($manager)->get(route('threats.findings.edit', $finding->id))->assertForbidden();
    $this->actingAs($manager)->patch(route('threats.correlation.review', $groupId), ['status' => 'confirmed'])->assertForbidden();
    $this->actingAs($manager)->get(route('threats.risk.create'))->assertForbidden();
    $this->actingAs($manager)->get(route('operations.incidents.create'))->assertForbidden();
    $this->actingAs($manager)->get(route('operations.assets.create'))->assertForbidden();
    $this->actingAs($manager)->get(route('integrations.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($manager)->get(route('admin.roles.index'))->assertForbidden();

    // 2. Security Analyst: scans, findings triage, correlation review, risk reassess, scan escalation, assets, view integrations
    //    Forbidden: modifying integrations, editing incidents directly, assigning responders, /admin/*
    $analyst = User::factory()->withRole('security_analyst')->create();
    Http::fake([
        'https://analyst-scan.example.com/*' => Http::response('<html><body>OK</body></html>', 200),
    ]);

    $this->actingAs($analyst)->post(route('scans.store'), ['url' => 'https://analyst-scan.example.com'])->assertRedirect();
    $this->actingAs($analyst)->get(route('threats.findings.edit', $finding->id))->assertOk();
    $this->actingAs($analyst)->patch(route('threats.correlation.review', $groupId), ['status' => 'confirmed'])->assertRedirect();
    $this->actingAs($analyst)->get(route('threats.risk.create'))->assertOk();
    $this->actingAs($analyst)->post(route('scans.escalate', $scan->id))->assertRedirect();
    $this->actingAs($analyst)->get(route('integrations.index'))->assertOk();

    $this->actingAs($analyst)->get(route('integrations.create'))->assertForbidden();
    $this->actingAs($analyst)->get(route('operations.incidents.edit', $incidentId))->assertForbidden();
    $this->actingAs($analyst)->post(route('operations.incidents.actions.store', $incidentId), [
        'action_type' => 'note',
        'description' => 'Should be forbidden',
    ])->assertForbidden();
    $this->actingAs($analyst)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($analyst)->get(route('admin.roles.index'))->assertForbidden();

    // 3. Incident Responder: manages incidents & logs actions, views threats; forbidden on scan submit, finding edit, assets manage, /admin/*
    $responder = User::factory()->withRole('incident_responder')->create();
    $this->actingAs($responder)->get(route('operations.incidents.edit', $incidentId))->assertOk();
    $this->actingAs($responder)->post(route('operations.incidents.actions.store', $incidentId), [
        'action_type' => 'containment',
        'description' => 'Contained endpoint access',
    ])->assertSessionHas('success');

    $this->actingAs($responder)->post(route('scans.store'), ['url' => 'https://example.com'])->assertForbidden();
    $this->actingAs($responder)->get(route('threats.findings.edit', $finding->id))->assertForbidden();
    $this->actingAs($responder)->get(route('threats.risk.create'))->assertForbidden();
    $this->actingAs($responder)->get(route('operations.assets.create'))->assertForbidden();
    $this->actingAs($responder)->get(route('integrations.index'))->assertForbidden();
    $this->actingAs($responder)->get(route('admin.users.index'))->assertForbidden();
});

test('administrator can manage user accounts, roles, activation status, and respects safety guards', function () {
    $admin = User::factory()->withRole('administrator')->create();
    $analystRole = Role::where('name', 'security_analyst')->firstOrFail();
    $adminRole = Role::where('name', 'administrator')->firstOrFail();

    // List & Create User
    $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
    $this->actingAs($admin)->get(route('admin.users.create'))->assertOk();

    $newEmail = 'provisioned-'.uniqid().'@example.com';
    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Provisioned Analyst',
        'email' => $newEmail,
        'password' => 'StrongPassword123!',
        'password_confirmation' => 'StrongPassword123!',
        'is_active' => true,
        'mark_verified' => true,
        'role_ids' => [$analystRole->id],
    ])->assertRedirect();

    $provisioned = User::where('email', $newEmail)->firstOrFail();
    expect($provisioned->hasRole('security_analyst'))->toBeTrue()
        ->and($provisioned->is_active)->toBeTrue();

    // Update User & Toggle Active
    $this->actingAs($admin)->put(route('admin.users.update', $provisioned->id), [
        'name' => 'Updated Analyst Name',
        'email' => $newEmail,
        'is_active' => true,
        'mark_verified' => true,
        'role_ids' => [$analystRole->id],
    ])->assertRedirect();

    expect($provisioned->fresh()->name)->toBe('Updated Analyst Name');

    $this->actingAs($admin)->patch(route('admin.users.toggle-active', $provisioned->id))
        ->assertSessionHas('success');
    expect($provisioned->fresh()->is_active)->toBeFalse();

    // Guard 1: Admin cannot deactivate themselves
    $this->actingAs($admin)->patch(route('admin.users.toggle-active', $admin->id))
        ->assertSessionHas('error');
    expect($admin->fresh()->is_active)->toBeTrue();

    // Guard 2: Cannot strip admin role from or deactivate the last active administrator
    // Ensure no other active admin exists inside this test transaction
    DB::table('user_roles')
        ->where('role_id', $adminRole->id)
        ->where('user_id', '!=', $admin->id)
        ->delete();

    $this->actingAs($admin)->put(route('admin.users.update', $admin->id), [
        'name' => $admin->name,
        'email' => $admin->email,
        'is_active' => true,
        'mark_verified' => true,
        'role_ids' => [$analystRole->id],
    ])->assertSessionHasErrors('role_ids');

    expect($admin->fresh()->hasRole('administrator'))->toBeTrue();

    // Audit entries recorded for admin user mutations
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'user.created',
        'entity_type' => 'users',
        'entity_id' => $provisioned->id,
    ]);
});

test('administrator can manage custom roles and system role safeguards hold', function () {
    $admin = User::factory()->withRole('administrator')->create();
    $dashboardPerm = Permission::where('name', 'dashboard.view')->firstOrFail();
    $threatsViewPerm = Permission::where('name', 'threats.view')->firstOrFail();

    $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk();

    // Create custom role
    $slug = 'tier1_observer_'.uniqid();
    $this->actingAs($admin)->post(route('admin.roles.store'), [
        'name' => $slug,
        'description' => 'Read-only SOC observer',
        'permission_ids' => [$dashboardPerm->id, $threatsViewPerm->id],
    ])->assertRedirect();

    $customRole = Role::where('name', $slug)->firstOrFail();
    expect($customRole->is_system_role)->toBeFalse()
        ->and($customRole->permissions()->count())->toBe(2);

    // Assign user to custom role -> deletion must be blocked while assigned
    $assignedUser = User::factory()->create();
    $assignedUser->roles()->attach($customRole->id, ['assigned_by' => $admin->id, 'assigned_at' => now()]);

    $this->actingAs($admin)->delete(route('admin.roles.destroy', $customRole->id))
        ->assertSessionHas('error');
    expect(Role::find($customRole->id))->not->toBeNull();

    // Unassign user -> custom role can now be deleted
    $assignedUser->roles()->detach($customRole->id);
    $this->actingAs($admin)->delete(route('admin.roles.destroy', $customRole->id))
        ->assertRedirect(route('admin.roles.index'));
    expect(Role::find($customRole->id))->toBeNull();

    // Guard: System role cannot be renamed or deleted
    $analystRole = Role::where('name', 'security_analyst')->firstOrFail();
    $this->actingAs($admin)->put(route('admin.roles.update', $analystRole->id), [
        'name' => 'renamed_system_role',
        'description' => 'Attempted rename',
        'permission_ids' => [$dashboardPerm->id],
    ])->assertSessionHasErrors('name');

    $this->actingAs($admin)->delete(route('admin.roles.destroy', $analystRole->id))
        ->assertSessionHas('error');

    // Guard: Administrator role must keep users.manage and roles.manage
    $adminRole = Role::where('name', 'administrator')->firstOrFail();
    $this->actingAs($admin)->put(route('admin.roles.update', $adminRole->id), [
        'name' => 'administrator',
        'description' => $adminRole->description,
        'permission_ids' => [$dashboardPerm->id],
    ])->assertSessionHasErrors('permission_ids');
});

test('rbac assign-role artisan command attaches a role to a user', function () {
    $user = User::factory()->create();

    $this->artisan('rbac:assign-role', [
        'email' => $user->email,
        'role' => 'administrator',
    ])->assertSuccessful();

    expect($user->fresh()->hasRole('administrator'))->toBeTrue();
});
