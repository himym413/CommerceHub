import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';
import Error from '@/components/ui/error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from '@/components/ui/toast';
import type { Role } from '@/types/role';
import { useForm, usePage } from '@inertiajs/react';
import RolePermissions from './role-permissions';
import { useState } from 'react';
import DeleteRoleDialog from './delete-role-dialog';

type RoleDetailsProps = {
    role: Role;
};

export default function RoleDetails({ role }: RoleDetailsProps) {
    const { auth } = usePage().props;
    const canManageRoles = auth.can.manageRoles;
    const canUpdateRole = canManageRoles && role.can_update;

    const [isDeleteDialogOpen, setIsDeleteDialogOpen] = useState(false);

    const form = useForm({
        name: role.name,
        description: role.description ?? '',
        permissions: role.permissions.map((permission) => ({
            name: permission.name,
            access_level: permission.access_level,
        })),
    });

    return (
        <Card className="min-w-0 gap-0 overflow-hidden rounded-lg border-storefront-border bg-storefront-surface py-0 shadow-none">
            <form
                onSubmit={(event) => {
                    event.preventDefault();

                    if (!canUpdateRole || form.processing) {
                        return;
                    }

                    form.patch(`/admin/roles/${role.id}`, {
                        preserveScroll: true,
                        onSuccess: () => {
                            form.setDefaults();
                            toast.add({
                                title: 'Role updated',
                                type: 'success',
                            });
                        },
                    });
                }}
            >
                <CardHeader className="px-5 pt-5 pb-5 sm:px-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex min-w-0 flex-wrap items-center gap-3">
                            <h2 className="min-w-0 text-xl font-bold wrap-break-word text-storefront-ink">
                                {role.name}
                            </h2>

                            <span className="shrink-0 rounded-full bg-storefront-brand/10 px-2.5 py-1 text-xs font-medium whitespace-nowrap text-storefront-brand tabular-nums">
                                {role.staff_count}{' '}
                                {role.staff_count === 1 ? 'member' : 'members'}
                            </span>
                        </div>

                        {canManageRoles && role.slug !== 'admin' && (
                            <Button
                                type="button"
                                variant="destructive"
                                disabled={
                                    form.processing || role.staff_count > 0
                                }
                                onClick={() => setIsDeleteDialogOpen(true)}
                                className="shrink-0 cursor-pointer transition-opacity hover:opacity-90"
                            >
                                Delete role
                            </Button>
                        )}
                    </div>

                    {canManageRoles &&
                        role.slug !== 'admin' &&
                        role.staff_count > 0 && (
                            <p className="mt-2 text-xs text-storefront-muted">
                                Reassign all staff members before deleting this
                                role.
                            </p>
                        )}
                </CardHeader>

                <CardContent className="space-y-6 px-5 pb-6 sm:px-6">
                    <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1.25fr)]">
                        <div className="min-w-0 space-y-2">
                            <Label
                                htmlFor="role-name"
                                className="text-sm font-medium text-storefront-ink"
                            >
                                Role name
                            </Label>

                            <Input
                                id="role-name"
                                name="name"
                                value={form.data.name}
                                readOnly={!canUpdateRole || form.processing}
                                required
                                maxLength={100}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                            />

                            {form.errors.name && (
                                <Error message={form.errors.name} />
                            )}
                        </div>

                        <div className="min-w-0 space-y-2">
                            <Label
                                htmlFor="role-description"
                                className="text-sm font-medium text-storefront-ink"
                            >
                                Description
                            </Label>

                            <Input
                                id="role-description"
                                name="description"
                                value={form.data.description}
                                readOnly={!canUpdateRole || form.processing}
                                maxLength={255}
                                placeholder="No description provided."
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                            />

                            {form.errors.description && (
                                <Error message={form.errors.description} />
                            )}
                        </div>
                    </div>

                    <RolePermissions
                        permissions={role.permissions}
                        values={form.data.permissions}
                        errors={form.errors}
                        readOnly={
                            !canUpdateRole ||
                            form.processing ||
                            role.slug === 'admin'
                        }
                        onChange={(name, accessLevel) => {
                            form.setData(
                                'permissions',
                                form.data.permissions.map((item) =>
                                    item.name === name
                                        ? { ...item, access_level: accessLevel }
                                        : item,
                                ),
                            );
                        }}
                    />
                </CardContent>

                <CardFooter className="flex flex-col items-start justify-between gap-4 border-t border-storefront-border px-5 py-5 sm:flex-row sm:items-center sm:px-6">
                    <p className="text-xs text-storefront-muted">
                        Changes apply to everyone with this role.
                    </p>

                    {canUpdateRole && (
                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => {
                                    form.reset();
                                    form.clearErrors();
                                }}
                                className="cursor-pointer"
                            >
                                Cancel
                            </Button>

                            <Button
                                type="submit"
                                disabled={form.processing}
                                className="cursor-pointer bg-storefront-brand text-storefront-surface hover:bg-storefront-brand hover:opacity-90"
                            >
                                {form.processing
                                    ? 'Saving changes...'
                                    : 'Save changes'}
                            </Button>
                        </div>
                    )}
                </CardFooter>
            </form>

            {isDeleteDialogOpen && (
                <DeleteRoleDialog
                    role={role}
                    onClose={() => setIsDeleteDialogOpen(false)}
                />
            )}
        </Card>
    );
}
