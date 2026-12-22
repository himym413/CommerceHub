import StaffTable from '@/components/admin/staff/staff-table';
import UpdateStaffStatusDialog from '@/components/admin/staff/update-staff-status-dialog';
import FilterSelect from '@/components/filter-select';
import PaginationBlock from '@/components/pagination-block';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import Error from '@/components/ui/error';
import { Input } from '@/components/ui/input';
import AdminLayout from '@/layouts/admin-layout';
import type { Paginated } from '@/types/pagination';
import type { Role } from '@/types/role';
import type { StaffMember } from '@/types/staff';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState, type SyntheticEvent } from 'react';

type StaffProps = {
    staff: Paginated<StaffMember>;
    roles: Pick<Role, 'id' | 'name'>[];
    filters: {
        search: string;
        role: string | null;
        status: boolean | null;
    };
};

export default function Staff({ staff, roles, filters }: StaffProps) {
    const { auth } = usePage().props;
    const canManageStaff = auth.can.manageStaff;

    const [selectedStaff, setSelectedStaff] = useState<StaffMember | null>(
        null,
    );

    const form = useForm({
        search: filters.search,
        role: filters.role ?? 'all',
        status: filters.status === null ? 'all' : filters.status ? '1' : '0',
    });

    const roleOptions = [
        { label: 'All roles', value: 'all' },
        ...roles.map(({ id, name }) => ({
            label: name,
            value: String(id),
        })),
    ];

    const statusOptions = [
        { label: 'All statuses', value: 'all' },
        { label: 'Only active', value: '1' },
        { label: 'Only inactive', value: '0' },
    ];

    function handleSubmit(event: SyntheticEvent<HTMLFormElement>) {
        event.preventDefault();

        form.transform((data) => ({
            search: data.search.trim() || undefined,
            role: data.role === 'all' ? undefined : data.role,
            status: data.status === 'all' ? undefined : data.status,
        }));

        form.get('/admin/staff', {
            preserveState: true,
            preserveScroll: true,
        });
    }

    return (
        <AdminLayout
            title="Staff"
            subtitle="Manage staff accounts and their assigned roles."
            actions={
                canManageStaff && (
                    <Link
                        href="/admin/staff/create"
                        className="inline-flex items-center gap-2 rounded-lg bg-storefront-brand px-4 py-2 text-sm font-medium text-storefront-canvas hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Add staff
                    </Link>
                )
            }
        >
            <Card>
                <form
                    method="get"
                    action="/admin/staff"
                    onSubmit={handleSubmit}
                >
                    <CardHeader className="grid w-full gap-3 lg:grid-cols-[minmax(0,1fr)_12rem_12rem_auto_auto]">
                        <div className="relative">
                            <Search
                                aria-hidden="true"
                                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                type="search"
                                aria-label="Search staff by name or email"
                                placeholder="Search staff…"
                                maxLength={100}
                                value={form.data.search}
                                onChange={(event) =>
                                    form.setData('search', event.target.value)
                                }
                                className="pl-9"
                            />
                        </div>

                        <FilterSelect
                            options={roleOptions}
                            value={form.data.role}
                            onChange={(value) =>
                                form.setData('role', value ?? 'all')
                            }
                            label="Filter by role"
                        />

                        <FilterSelect
                            options={statusOptions}
                            value={form.data.status}
                            onChange={(value) =>
                                form.setData('status', value ?? 'all')
                            }
                            label="Filter by status"
                        />

                        <Button
                            type="submit"
                            variant="default"
                            disabled={form.processing}
                            className="w-full cursor-pointer bg-storefront-brand hover:bg-storefront-brand hover:opacity-90"
                        >
                            Search
                        </Button>

                        <Button
                            type="button"
                            variant="outline"
                            disabled={form.processing}
                            className="w-full cursor-pointer"
                            onClick={() => {
                                router.get(
                                    '/admin/staff',
                                    {},
                                    {
                                        preserveState: false,
                                        preserveScroll: true,
                                    },
                                );
                            }}
                        >
                            Clear filters
                        </Button>
                    </CardHeader>

                    {form.errors.search && (
                        <Error message={form.errors.search} />
                    )}
                    {form.errors.role && <Error message={form.errors.role} />}
                    {form.errors.status && (
                        <Error message={form.errors.status} />
                    )}
                </form>

                <CardContent>
                    <StaffTable
                        staff={staff.data}
                        onChangeStatus={(member) => setSelectedStaff(member)}
                    />
                </CardContent>

                <PaginationBlock items={staff} label="staff members" />
            </Card>

            {canManageStaff && selectedStaff && (
                <UpdateStaffStatusDialog
                    key={selectedStaff.id}
                    staff={selectedStaff}
                    onClose={() => setSelectedStaff(null)}
                />
            )}
        </AdminLayout>
    );
}
