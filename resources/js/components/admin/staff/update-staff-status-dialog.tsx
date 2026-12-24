import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import Error from '@/components/ui/error';
import { toast } from '@/components/ui/toast';
import type { StaffMember } from '@/types/staff';
import { useForm } from '@inertiajs/react';

type UpdateStaffStatusDialogProps = {
    staff: StaffMember;
    onClose: () => void;
};

export default function UpdateStaffStatusDialog({
    staff,
    onClose,
}: UpdateStaffStatusDialogProps) {
    const form = useForm({
        is_active: !staff.is_active,
    });

    const action = form.data.is_active ? 'Reactivate' : 'Deactivate';

    return (
        <Dialog
            open={true}
            onOpenChange={(isOpen) => {
                if (!isOpen && !form.processing) {
                    onClose();
                }
            }}
        >
            <DialogContent className="sm:max-w-sm">
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();

                        if (form.processing) {
                            return;
                        }

                        form.patch(`/admin/staff/${staff.id}/status`, {
                            preserveScroll: true,
                            onSuccess: () => {
                                onClose();

                                toast.add({
                                    title: form.data.is_active
                                        ? 'Staff member reactivated'
                                        : 'Staff member deactivated',
                                    type: 'success',
                                });
                            },
                        });
                    }}
                >
                    <DialogHeader>
                        <DialogTitle>{action} staff member</DialogTitle>
                        <DialogDescription>
                            Are you sure you want to {action.toLowerCase()}{' '}
                            <span className="font-semibold">
                                {staff.first_name} {staff.last_name}
                            </span>
                            ?
                            {!form.data.is_active &&
                                ' They will lose access to the admin area.'}
                        </DialogDescription>
                    </DialogHeader>

                    {form.errors.is_active && (
                        <Error message={form.errors.is_active} />
                    )}

                    <DialogFooter>
                        <DialogClose
                            render={
                                <Button
                                    variant="outline"
                                    type="button"
                                    className="hover:cursor-pointer"
                                    disabled={form.processing}
                                >
                                    Cancel
                                </Button>
                            }
                        />
                        <Button
                            type="submit"
                            variant={
                                form.data.is_active ? 'default' : 'destructive'
                            }
                            disabled={form.processing}
                            className={`cursor-pointer ${
                                form.data.is_active
                                    ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                                    : ''
                            }`}
                        >
                            {form.processing ? 'Updating...' : action}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
