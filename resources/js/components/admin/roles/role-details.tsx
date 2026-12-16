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
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { toast } from '@/components/ui/toast';
import type { Role } from '@/types/role';
import { useForm, usePage } from '@inertiajs/react';

type RoleDetailsProps = {
    role: Role;
};

const accessLevels = [
    {
        label: 'None',
        value: 0,
    },
    {
        label: 'View',
        value: 1,
    },
    {
        label: 'Edit',
        value: 2,
    },
] as const;

export default function RoleDetails({ role }: RoleDetailsProps) {
    const { auth } = usePage().props;
    const canManageRoles = auth.can.manageRoles;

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

                    if (!canManageRoles || form.processing) {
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
                    <div className="flex flex-wrap items-center gap-3">
                        <h2 className="min-w-0 text-xl font-bold wrap-break-word text-storefront-ink">
                            {role.name}
                        </h2>

                        <span className="shrink-0 rounded-full bg-storefront-brand/10 px-2.5 py-1 text-xs font-medium whitespace-nowrap text-storefront-brand tabular-nums">
                            {role.staff_count}{' '}
                            {role.staff_count === 1 ? 'member' : 'members'}
                        </span>
                    </div>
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
                                readOnly={!canManageRoles || form.processing}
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
                                readOnly={!canManageRoles || form.processing}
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

                    <section
                        aria-labelledby="role-permissions-heading"
                        className="border-t border-storefront-border pt-5"
                    >
                        <h3
                            id="role-permissions-heading"
                            className="text-lg font-semibold text-storefront-ink"
                        >
                            Permissions
                        </h3>

                        <p className="mt-1 text-sm text-storefront-muted">
                            Review the access level for each area.
                        </p>

                        <div className="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs leading-5 text-storefront-muted">
                            <p>
                                <span className="font-medium text-storefront-ink">
                                    None:
                                </span>{' '}
                                no access
                            </p>

                            <p>
                                <span className="font-medium text-storefront-ink">
                                    View:
                                </span>{' '}
                                read only
                            </p>

                            <p>
                                <span className="font-medium text-storefront-ink">
                                    Edit:
                                </span>{' '}
                                create, update and delete
                            </p>
                        </div>

                        <div className="mt-4 overflow-hidden rounded-lg border border-storefront-border">
                            {form.errors.permissions && (
                                <Error message={form.errors.permissions} />
                            )}

                            <Table aria-labelledby="role-permissions-heading">
                                <TableHeader>
                                    <TableRow className="border-storefront-border bg-storefront-brand/5 hover:bg-storefront-brand/5">
                                        <TableHead className="px-4 py-3 text-xs font-semibold text-storefront-ink">
                                            Permission
                                        </TableHead>

                                        <TableHead className="w-36 px-4 py-3 text-xs font-semibold text-storefront-ink sm:w-44">
                                            Access level
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>

                                <TableBody>
                                    {role.permissions.map(
                                        (permission, index) => {
                                            const currentLevel =
                                                form.data.permissions.find(
                                                    (item) =>
                                                        item.name ===
                                                        permission.name,
                                                )?.access_level ??
                                                permission.access_level;

                                            const permissionError =
                                                form.errors[
                                                    `permissions.${index}.access_level`
                                                ];

                                            return (
                                                <TableRow
                                                    key={permission.id}
                                                    className="border-storefront-border hover:bg-storefront-brand/5"
                                                >
                                                    <TableCell className="px-4 py-3.5 text-sm font-medium wrap-break-word whitespace-normal text-storefront-ink">
                                                        {permission.label}
                                                    </TableCell>

                                                    <TableCell className="px-4 py-3.5">
                                                        <RadioGroup
                                                            name={`permission-${permission.name}`}
                                                            aria-label={`Access level for ${permission.label}`}
                                                            value={currentLevel}
                                                            readOnly={
                                                                !canManageRoles ||
                                                                form.processing ||
                                                                role.slug ===
                                                                    'admin'
                                                            }
                                                            onValueChange={(
                                                                value,
                                                            ) => {
                                                                if (
                                                                    value !==
                                                                        0 &&
                                                                    value !==
                                                                        1 &&
                                                                    value !== 2
                                                                ) {
                                                                    return;
                                                                }

                                                                form.setData(
                                                                    'permissions',
                                                                    form.data.permissions.map(
                                                                        (
                                                                            item,
                                                                        ) =>
                                                                            item.name ===
                                                                            permission.name
                                                                                ? {
                                                                                      ...item,
                                                                                      access_level:
                                                                                          value,
                                                                                  }
                                                                                : item,
                                                                    ),
                                                                );
                                                            }}
                                                            className="inline-flex items-center gap-0 overflow-hidden rounded-md border border-storefront-border"
                                                        >
                                                            {accessLevels.map(
                                                                (
                                                                    accessLevel,
                                                                ) => (
                                                                    <Label
                                                                        key={
                                                                            accessLevel.value
                                                                        }
                                                                        className={`flex min-w-16 items-center justify-center gap-2 px-3 py-2 text-xs font-medium ${
                                                                            currentLevel ===
                                                                            accessLevel.value
                                                                                ? 'bg-storefront-brand text-storefront-surface'
                                                                                : `bg-storefront-surface text-storefront-muted ${role.slug !== 'admin' ? 'cursor-pointer hover:bg-storefront-brand/5' : ''}`
                                                                        }`}
                                                                    >
                                                                        <RadioGroupItem
                                                                            value={
                                                                                accessLevel.value
                                                                            }
                                                                        />
                                                                        {
                                                                            accessLevel.label
                                                                        }
                                                                    </Label>
                                                                ),
                                                            )}
                                                        </RadioGroup>

                                                        {permissionError && (
                                                            <div className="mt-2">
                                                                <Error
                                                                    message={
                                                                        permissionError
                                                                    }
                                                                />
                                                            </div>
                                                        )}
                                                    </TableCell>
                                                </TableRow>
                                            );
                                        },
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                    </section>
                </CardContent>

                <CardFooter className="flex flex-col items-start justify-between gap-4 border-t border-storefront-border px-5 py-5 sm:flex-row sm:items-center sm:px-6">
                    <p className="text-xs text-storefront-muted">
                        Changes apply to everyone with this role.
                    </p>

                    {canManageRoles && (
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
        </Card>
    );
}
