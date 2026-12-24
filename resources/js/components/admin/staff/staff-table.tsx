import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { StaffMember } from '@/types/staff';
import { Link, usePage } from '@inertiajs/react';
import {
    MoreHorizontalIcon,
    Pencil,
    Shield,
    Power,
    PowerOff,
} from 'lucide-react';

type StaffTableProps = {
    staff: StaffMember[];
    onChangeStatus: (member: StaffMember) => void;
};

export default function StaffTable({ staff, onChangeStatus }: StaffTableProps) {
    const { auth } = usePage().props;
    const canManageStaff = auth.can.manageStaff;

    return (
        <Table>
            <TableHeader>
                <TableRow className="bg-muted-foreground/10 hover:bg-muted-foreground/10">
                    <TableHead className="font-bold">Staff member</TableHead>
                    <TableHead className="font-bold">Role</TableHead>
                    <TableHead className="font-bold">Status</TableHead>
                    {canManageStaff && (
                        <TableHead className="text-right font-bold">
                            Actions
                        </TableHead>
                    )}{' '}
                </TableRow>
            </TableHeader>

            <TableBody>
                {staff.length === 0 && (
                    <TableRow>
                        <TableCell
                            colSpan={canManageStaff ? 4 : 3}
                            className="py-10 text-center text-storefront-muted"
                        >
                            No staff members found.
                        </TableCell>
                    </TableRow>
                )}

                {staff.map((member) => {
                    const {
                        id,
                        first_name,
                        last_name,
                        email,
                        is_active,
                        role,
                    } = member;

                    return (
                        <TableRow key={id}>
                            <TableCell>
                                <div className="space-y-0.5">
                                    <p className="font-medium">
                                        {first_name} {last_name}
                                    </p>
                                    <p className="text-xs text-storefront-muted">
                                        {email}
                                    </p>
                                </div>
                            </TableCell>

                            <TableCell>
                                <span className="inline-flex items-center gap-1.5 rounded-md border border-storefront-border bg-storefront-brand/5 px-2 py-1 text-xs font-medium text-storefront-ink">
                                    <Shield
                                        aria-hidden="true"
                                        className="size-3.5 shrink-0"
                                    />
                                    {role.name}
                                </span>
                            </TableCell>

                            <TableCell>
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap ${
                                        is_active
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-storefront-muted/10 text-storefront-muted'
                                    }`}
                                >
                                    <span
                                        aria-hidden="true"
                                        className="size-1.5 shrink-0 rounded-full bg-current"
                                    />
                                    {is_active ? 'Active' : 'Inactive'}
                                </span>
                            </TableCell>

                            {canManageStaff && (
                                <TableCell className="text-right">
                                    <DropdownMenu>
                                        <DropdownMenuTrigger
                                            render={
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    aria-label={`Actions for ${first_name} ${last_name}`}
                                                >
                                                    <MoreHorizontalIcon aria-hidden="true" />
                                                </Button>
                                            }
                                        />

                                        <DropdownMenuContent
                                            align="start"
                                            className="w-40"
                                        >
                                            <DropdownMenuGroup>
                                                {member.can_update && (
                                                    <DropdownMenuItem
                                                        variant="default"
                                                        className="cursor-pointer"
                                                        render={
                                                            <Link
                                                                href={`/admin/staff/${id}/edit`}
                                                            />
                                                        }
                                                    >
                                                        <Pencil aria-hidden="true" />
                                                        Edit
                                                    </DropdownMenuItem>
                                                )}

                                                <DropdownMenuItem
                                                    variant={
                                                        is_active
                                                            ? 'destructive'
                                                            : 'default'
                                                    }
                                                    className={`cursor-pointer ${
                                                        !is_active
                                                            ? 'bg-emerald-50 font-medium text-emerald-700 data-highlighted:bg-emerald-100 data-highlighted:text-emerald-800 [&_svg]:text-emerald-600'
                                                            : ''
                                                    }`}
                                                    disabled={
                                                        is_active &&
                                                        id === auth.user?.id
                                                    }
                                                    onClick={() =>
                                                        onChangeStatus(member)
                                                    }
                                                >
                                                    {is_active ? (
                                                        <PowerOff aria-hidden="true" />
                                                    ) : (
                                                        <Power aria-hidden="true" />
                                                    )}

                                                    {is_active
                                                        ? 'Deactivate'
                                                        : 'Reactivate'}
                                                </DropdownMenuItem>
                                            </DropdownMenuGroup>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </TableCell>
                            )}
                        </TableRow>
                    );
                })}
            </TableBody>
        </Table>
    );
}
