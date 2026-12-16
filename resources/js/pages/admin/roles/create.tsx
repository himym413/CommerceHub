import RolePermissions from '@/components/admin/roles/role-permissions';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardFooter } from '@/components/ui/card';
import Error from '@/components/ui/error';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { toast } from '@/components/ui/toast';
import AdminLayout from '@/layouts/admin-layout';
import type { CreateRolePermission } from '@/types/role';
import { router, useForm } from '@inertiajs/react';

type CreateRoleProps = {
    permissions: CreateRolePermission[];
};

export default function CreateRole({ permissions }: CreateRoleProps) {
    const form = useForm({
        name: '',
        description: '',
        permissions: permissions.map((permission) => ({
            name: permission.name,
            access_level: permission.access_level,
        })),
    });

    return (
        <AdminLayout title="Create a new role">
            <Card className="min-w-0 gap-0 overflow-hidden rounded-lg border-storefront-border bg-storefront-surface py-0 shadow-none">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (form.processing) {
                            return;
                        }

                        form.post('/admin/roles', {
                            onSuccess: () => {
                                toast.add({
                                    title: 'Role created',
                                    type: 'success',
                                });
                            },
                        });
                    }}
                >
                    <CardContent className="space-y-6 px-5 py-6 sm:px-6">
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
                                    readOnly={form.processing}
                                    required
                                    maxLength={100}
                                    placeholder="e.g. Warehouse Manager"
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
                                    readOnly={form.processing}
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
                            permissions={permissions}
                            values={form.data.permissions}
                            errors={form.errors}
                            readOnly={form.processing}
                            onChange={(name, accessLevel) => {
                                form.setData(
                                    'permissions',
                                    form.data.permissions.map((item) =>
                                        item.name === name
                                            ? {
                                                  ...item,
                                                  access_level: accessLevel,
                                              }
                                            : item,
                                    ),
                                );
                            }}
                        />
                    </CardContent>

                    <CardFooter className="flex flex-col items-start justify-between gap-4 border-t border-storefront-border px-5 py-5 sm:flex-row sm:items-center sm:px-6">
                        <p className="text-xs text-storefront-muted">
                            Staff assigned to this role will inherit these
                            permissions.
                        </p>

                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => router.visit('/admin/roles')}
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
                                    ? 'Creating role...'
                                    : 'Create role'}
                            </Button>
                        </div>
                    </CardFooter>
                </form>
            </Card>
        </AdminLayout>
    );
}
