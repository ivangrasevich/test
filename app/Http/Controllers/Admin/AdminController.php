<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\ModuleNotFoundException;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasNotificationTrait;
use App\Http\Controllers\Traits\HasPermissionTrait;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;

class AdminController extends Controller
{
    use HasNotificationTrait, HasPermissionTrait;

    protected const ACTION_INDEX = 0;
    protected const ACTION_CREATE = 1;
    protected const ACTION_EDIT = 2;

    protected string $module;

    /**
     * @param array<string,mixed> $withData
     * @return Factory|View|Application
     * @throws ModuleNotFoundException
     */
    protected function view(string $view, array $withData = []): Factory|View|Application
    {
        $viewName = $view;

        /**
         * @phpstan-ignore-next-line
         */
        return view($viewName, array_merge([
            'module' => $this->module,
        ], $withData));
    }

    /**
     * @throws ModuleNotFoundException
     */
    protected function getActionView(int $action): string
    {
        $views = [
            "admin.views.{$this->module}.index",
            "admin.views.{$this->module}.store",
            "admin.views.{$this->module}.update",
        ];

        return $views[$action];
    }

    /**
     * @return Factory|View|Application
     * @throws ModuleNotFoundException
     */
    public function index(): Factory|View|Application
    {
        return $this->view($this->getActionView(self::ACTION_INDEX));
    }
}
