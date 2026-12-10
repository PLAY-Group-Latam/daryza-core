<?php

namespace App\Http\Web\Controllers;

use App\Http\Web\Requests\Users\StoreUserRequest;
use App\Http\Web\Requests\Users\UpdateUserRequest;
use App\Http\Web\Services\UserService;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserController extends Controller
{
    public function __construct(protected UserService $userService) {}

    public function index()
    {
        $perPage = request()->input('per_page', 10);
        $search = request()->input('search');

        $paginatedUsers = User::query()
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('id', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        return Inertia::render('users/Index', [
            'paginatedUsers' => $paginatedUsers,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->validated());

        return back()->with('flash', [
            'type' => 'success',
            'message' => 'Usuario creado correctamente.',
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update($user, $request->validated());

        return back()->with('flash', [
            'type' => 'success',
            'message' => 'Usuario actualizado correctamente.',
        ]);
    }

    /**
     * REQ-02 IAM-08: "eliminar" desactiva al usuario (no se borra).
     */
    public function destroy(User $user)
    {
        try {
            $this->userService->deactivate($user, request()->user());

            return back()->with('flash', [
                'type' => 'success',
                'message' => 'Usuario desactivado correctamente.',
            ]);
        } catch (\DomainException $e) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    /**
     * REQ-02 IAM-03: reiniciar la 2FA de otro usuario desde el panel (sin entrar al servidor).
     */
    public function resetMfa(User $user): RedirectResponse
    {
        try {
            $this->userService->resetMfa($user, request()->user());

            return back()->with('flash', [
                'type' => 'success',
                'message' => "Verificación en dos pasos reiniciada. Se avisó a {$user->email} por correo.",
            ]);
        } catch (\DomainException $e) {
            return back()->with('flash', [
                'type' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function activate(User $user): RedirectResponse
    {
        $this->userService->activate($user, request()->user());

        return back()->with('flash', [
            'type' => 'success',
            'message' => 'Usuario reactivado correctamente.',
        ]);
    }
}
