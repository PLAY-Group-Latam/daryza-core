'use client';

import { Button } from '@/components/ui/button';
import { formatDate } from '@/lib/helpers/formatDate';
import { User } from '@/types/user';
import { router } from '@inertiajs/react';
import { ColumnDef } from '@tanstack/react-table';
import { Edit, UserCheck, UserX } from 'lucide-react';
import { DataTable } from '../tables/DataTable';
import { CreateOrUpdateUserModal } from './CreateOrUpdateUserModal';
import { ResetMfaDialog } from './ResetMfaDialog';
import { ToggleUserStatusDialog } from './ToggleUserStatusDialog';

interface TableListProps {
    data: Paginated<User>;
    filters?: {
        search?: string;
    };
}

export const columns: ColumnDef<User>[] = [
    {
        accessorKey: 'name',
        header: 'Nombre',
    },
    {
        accessorKey: 'email',
        header: 'Email',
    },
    {
        accessorKey: 'is_active',
        header: 'Estado',
        cell: ({ row }) =>
            row.original.is_active === false ? (
                <span className="text-sm font-medium text-red-700">
                    Inactivo
                </span>
            ) : (
                <span className="text-sm font-medium text-green-700">
                    Activo
                </span>
            ),
    },
    {
        accessorKey: 'two_factor_confirmed_at',
        header: '2 pasos',
        cell: ({ row }) =>
            row.original.two_factor_confirmed_at ? (
                <span className="text-sm font-medium text-green-700">
                    Configurada
                </span>
            ) : (
                <span className="text-sm font-medium text-amber-700">
                    Pendiente
                </span>
            ),
    },
    {
        accessorKey: 'created_at',
        header: 'Creado el',
        cell: ({ row }) => (
            <span>{formatDate(row.original.created_at, true)}</span>
        ),
    },
    {
        accessorKey: 'updated_at',
        header: 'Actualizado el',
        cell: ({ row }) => (
            <span>{formatDate(row.original.updated_at, true)}</span>
        ),
    },
    {
        id: 'actions',
        header: 'Acciones',
        cell: ({ row }) => {
            const user = row.original;

            return (
                <div className="flex items-center gap-2">
                    <CreateOrUpdateUserModal
                        user={user}
                        trigger={
                            <Button
                                type="button"
                                variant="outline"
                                size="icon"
                                title="Editar Usuario"
                            >
                                <Edit />
                            </Button>
                        }
                    />

                    <ResetMfaDialog
                        userId={user.id}
                        userName={user.name}
                        hasMfa={Boolean(user.two_factor_confirmed_at)}
                        isSuperAdmin={Boolean(user.is_super_admin)}
                    />

                    <ToggleUserStatusDialog
                        userId={user.id}
                        userName={user.name}
                        isActive={user.is_active !== false}
                        trigger={
                            user.is_active === false ? (
                                <Button
                                    variant="outline"
                                    size="icon"
                                    title="Reactivar usuario"
                                >
                                    <UserCheck />
                                </Button>
                            ) : (
                                <Button
                                    variant="destructive"
                                    size="icon"
                                    title="Desactivar usuario"
                                    className="bg-red-700!"
                                >
                                    <UserX />
                                </Button>
                            )
                        }
                    />
                </div>
            );
        },
    },
];

export default function TableList({ data, filters }: TableListProps) {
    const handleSearch = (value: string) => {
        router.get(
            window.location.pathname,
            { search: value },
            {
                preserveState: true,
                replace: true,
                only: ['paginatedUsers', 'filters'],
            },
        );
    };

    if (!data) return null;

    return (
        <DataTable
            columns={columns}
            data={data}
            onSearch={handleSearch}
            initialSearch={filters?.search ?? ''}
            placeholder="Buscar por nombre o email..."
        />
    );
}
