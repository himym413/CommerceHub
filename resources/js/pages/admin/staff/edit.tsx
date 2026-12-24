import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
} from '@/components/ui/card';
import {
    Field,
    FieldError,
    FieldGroup,
    FieldLabel,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectGroup,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { toast } from '@/components/ui/toast';
import AdminLayout from '@/layouts/admin-layout';
import type { Role } from '@/types/role';
import type { StaffMember } from '@/types/staff';
import { router, useForm } from '@inertiajs/react';

type EditStaffProps = {
    staff: Pick<
        StaffMember,
        'id' | 'first_name' | 'last_name' | 'email' | 'role_id'
    >;
    roles: Pick<Role, 'id' | 'name'>[];
    canChangeRole: boolean;
};

export default function EditStaff({
    staff,
    roles,
    canChangeRole,
}: EditStaffProps) {
    const form = useForm({
        first_name: staff.first_name,
        last_name: staff.last_name,
        email: staff.email,
        role_id: String(staff.role_id),
    });

    const roleOptions = roles.map((role) => ({
        label: role.name,
        value: String(role.id),
    }));

    return (
        <AdminLayout
            title="Edit staff member"
            subtitle="Update account details and role assignment."
        >
            <Card className="w-full max-w-3xl gap-0 overflow-hidden rounded-lg border-storefront-border bg-storefront-surface py-0 shadow-none">
                <form
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (form.processing || !form.isDirty) {
                            return;
                        }

                        form.patch(`/admin/staff/${staff.id}`, {
                            preserveScroll: true,
                            onSuccess: () => {
                                toast.add({
                                    title: 'Staff member updated',
                                    type: 'success',
                                });
                            },
                        });
                    }}
                >
                    <CardHeader className="px-5 py-5 sm:px-6">
                        <h2 className="text-lg font-semibold wrap-break-word text-storefront-ink">
                            {staff.first_name} {staff.last_name}
                        </h2>

                        <p className="text-sm text-storefront-muted">
                            Manage this staff member’s contact details and
                            access.
                        </p>
                    </CardHeader>

                    <CardContent className="px-5 pb-6 sm:px-6">
                        <FieldGroup className="grid gap-5 sm:grid-cols-2">
                            <Field data-invalid={!!form.errors.first_name}>
                                <FieldLabel htmlFor="first-name">
                                    First name
                                </FieldLabel>

                                <Input
                                    id="first-name"
                                    name="first_name"
                                    value={form.data.first_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'first_name',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="given-name"
                                    required
                                    maxLength={100}
                                    readOnly={form.processing}
                                    aria-invalid={!!form.errors.first_name}
                                    aria-describedby={
                                        form.errors.first_name
                                            ? 'first-name-error'
                                            : undefined
                                    }
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.first_name && (
                                    <FieldError id="first-name-error">
                                        {form.errors.first_name}
                                    </FieldError>
                                )}
                            </Field>

                            <Field data-invalid={!!form.errors.last_name}>
                                <FieldLabel htmlFor="last-name">
                                    Last name
                                </FieldLabel>

                                <Input
                                    id="last-name"
                                    name="last_name"
                                    value={form.data.last_name}
                                    onChange={(event) =>
                                        form.setData(
                                            'last_name',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="family-name"
                                    required
                                    maxLength={100}
                                    readOnly={form.processing}
                                    aria-invalid={!!form.errors.last_name}
                                    aria-describedby={
                                        form.errors.last_name
                                            ? 'last-name-error'
                                            : undefined
                                    }
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.last_name && (
                                    <FieldError id="last-name-error">
                                        {form.errors.last_name}
                                    </FieldError>
                                )}
                            </Field>

                            <Field
                                data-invalid={!!form.errors.email}
                                className="sm:col-span-2"
                            >
                                <FieldLabel htmlFor="email">
                                    Email address
                                </FieldLabel>

                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                    autoComplete="email"
                                    required
                                    maxLength={255}
                                    readOnly={form.processing}
                                    aria-invalid={!!form.errors.email}
                                    aria-describedby={
                                        form.errors.email
                                            ? 'email-error'
                                            : undefined
                                    }
                                    className="h-10 border-storefront-border bg-storefront-surface shadow-none"
                                />

                                {form.errors.email && (
                                    <FieldError id="email-error">
                                        {form.errors.email}
                                    </FieldError>
                                )}
                            </Field>

                            <Field
                                data-invalid={!!form.errors.role_id}
                                className="sm:col-span-2"
                            >
                                <FieldLabel htmlFor="role">Role</FieldLabel>

                                <Select
                                    name="role_id"
                                    items={roleOptions}
                                    value={form.data.role_id || null}
                                    onValueChange={(value) =>
                                        form.setData('role_id', value ?? '')
                                    }
                                    required
                                    disabled={!canChangeRole || form.processing}
                                >
                                    <SelectTrigger
                                        id="role"
                                        aria-invalid={!!form.errors.role_id}
                                        aria-describedby={
                                            form.errors.role_id
                                                ? 'role-description role-error'
                                                : 'role-description'
                                        }
                                        className="h-10 w-full border-storefront-border bg-storefront-surface shadow-none"
                                    >
                                        <SelectValue placeholder="Select a role" />
                                    </SelectTrigger>

                                    <SelectContent alignItemWithTrigger={false}>
                                        <SelectGroup>
                                            {roleOptions.map(
                                                ({ label, value }) => (
                                                    <SelectItem
                                                        key={value}
                                                        value={value}
                                                    >
                                                        {label}
                                                    </SelectItem>
                                                ),
                                            )}
                                        </SelectGroup>
                                    </SelectContent>
                                </Select>

                                <p
                                    id="role-description"
                                    className="text-xs leading-5 text-storefront-muted"
                                >
                                    {canChangeRole
                                        ? 'Changing the role updates this staff member’s permissions.'
                                        : 'You cannot change your own role.'}
                                </p>

                                {form.errors.role_id && (
                                    <FieldError id="role-error">
                                        {form.errors.role_id}
                                    </FieldError>
                                )}
                            </Field>
                        </FieldGroup>
                    </CardContent>

                    <CardFooter className="flex justify-end border-t border-storefront-border px-5 py-5 sm:px-6">
                        <div className="flex items-center gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => router.visit('/admin/staff')}
                                className="cursor-pointer"
                            >
                                Cancel
                            </Button>

                            <Button
                                type="submit"
                                disabled={form.processing || !form.isDirty}
                                className="cursor-pointer bg-storefront-brand text-storefront-canvas hover:bg-storefront-brand hover:opacity-90"
                            >
                                {form.processing
                                    ? 'Saving changes...'
                                    : 'Save changes'}
                            </Button>
                        </div>
                    </CardFooter>
                </form>
            </Card>
        </AdminLayout>
    );
}
