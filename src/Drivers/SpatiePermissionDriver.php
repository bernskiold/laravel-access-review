<?php

namespace Bernskiold\LaravelAccessReview\Drivers;

use Bernskiold\LaravelAccessReview\Contracts\Driver;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\PermissionRegistrar;

/**
 * Reads the roles and the permissions of spatie/laravel-permission.
 *
 * The driver reads the pivot tables and not the relations of the user model.
 * With the "teams" feature, the relations only give the roles of the current
 * team. A scheduled command has no current team, so the review would be empty.
 */
class SpatiePermissionDriver implements Driver
{
    public function __construct(
        protected PermissionRegistrar $registrar,
    ) {}

    public function roles(string $userModel): array
    {
        return $this->holders(
            new ($this->registrar->getRoleClass()),
            'model_has_roles',
            $this->registrar->pivotRole,
            $userModel,
        );
    }

    public function directPermissions(string $userModel): array
    {
        return array_filter($this->holders(
            new ($this->registrar->getPermissionClass()),
            'model_has_permissions',
            $this->registrar->pivotPermission,
            $userModel,
        ));
    }

    /**
     * Roles with the same name, for example for two guards or two teams, are
     * one role in the review.
     *
     * @param  class-string<Model>  $userModel
     * @return array<string, list<int|string>>
     */
    protected function holders(Model $model, string $pivotTable, string $pivotKey, string $userModel): array
    {
        $userKey = config('permission.column_names.model_morph_key');

        $userKeys = $model->getConnection()
            ->table(config("permission.table_names.{$pivotTable}"))
            ->where('model_type', (new $userModel)->getMorphClass())
            ->get([$pivotKey, $userKey])
            ->groupBy($pivotKey)
            ->map(fn ($rows) => $rows->pluck($userKey)->all());

        $holders = [];

        foreach ($model->newQuery()->toBase()->get([$model->getKeyName(), 'name']) as $row) {
            $holders[$row->name] = array_values(array_unique([
                ...$holders[$row->name] ?? [],
                ...$userKeys->get($row->{$model->getKeyName()}, []),
            ]));
        }

        return $holders;
    }
}
