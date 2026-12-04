<?php

namespace TornadoEngine\Access;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use TornadoEngine\Access\Models\Exclusion;
use TornadoEngine\Access\Models\PatternRule;
use TornadoEngine\Access\Models\Role;

/**
 * A role's address check: people with the role whose address doesn't match its address pattern,
 * and people whose address matches who don't have the role. The setup admin, excluded people and
 * the Admin role are left out.
 */
class AddressCheck
{
    /** @return array{wrong: Collection<int, User>, missing: Collection<int, User>} */
    public static function for(Role $role, ?Collection $users = null): array
    {
        if (! $role->address_pattern || $role->isAdmin()) {
            return ['wrong' => collect(), 'missing' => collect()];
        }

        $users ??= self::people();
        $has = array_flip(DB::table('access_role_user')->where('role_id', $role->id)->pluck('user_id')->all());
        [$wrong, $missing] = [collect(), collect()];
        foreach ($users as $user) {
            $matches = PatternRule::test($role->address_pattern, $user->email);
            if (isset($has[$user->id]) && ! $matches) {
                $wrong->push($user);
            } elseif (! isset($has[$user->id]) && $matches) {
                $missing->push($user);
            }
        }

        return ['wrong' => $wrong, 'missing' => $missing];
    }

    /**
     * How many people each role's check lists.
     *
     * @param  Collection<int, Role>  $roles
     * @return array<int, int> role id => count
     */
    public static function counts(Collection $roles): array
    {
        $roles = $roles->filter(fn (Role $role) => $role->address_pattern);
        if ($roles->isEmpty()) {
            return [];
        }

        $users = self::people();

        return $roles->mapWithKeys(fn (Role $role) => [$role->id => array_sum(array_map('count', self::for($role, $users)))])->all();
    }

    /** @return Collection<int, User> */
    private static function people(): Collection
    {
        return User::where('is_admin', false)->whereNotIn('email', Exclusion::select('email'))
            ->orderBy('name')->get(['id', 'name', 'email']);
    }
}
