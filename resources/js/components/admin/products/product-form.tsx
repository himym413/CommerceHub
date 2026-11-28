import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import Error from '@/components/ui/error';
import {
    Field,
    FieldDescription,
    FieldGroup,
    FieldLabel,
    FieldSet,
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
import { Textarea } from '@/components/ui/textarea';
import { toast } from '@/components/ui/toast';
import { CategoryOption, Product } from '@/types/product';
import { Link, useForm } from '@inertiajs/react';

type ProductFormProps = {
    product?: Product;
    categories: CategoryOption[];
};

export default function ProductForm({ product, categories }: ProductFormProps) {
    const hasCategories = categories.length > 0;
    const isEditing = product !== undefined;
    const submitUrl = isEditing
        ? `/admin/products/${product.id}`
        : '/admin/products';

    const form = useForm({
        _method: product ? 'patch' : 'post',
        category_id: product ? String(product.category_id) : '',
        name: product?.name ?? '',
        description: product?.description ?? '',
        sku: product?.sku ?? '',
        price: product?.price ?? '',
        available_stock: String(product?.available_stock ?? 0),
        is_active: product?.is_active ?? false,
        image: null as File | null,
    });

    const categoryOptions = categories.map((category) => ({
        label: category.name,
        value: String(category.id),
    }));

    return (
        <>
            {!hasCategories && (
                <Error message="A category must exist before you can save a product."></Error>
            )}

            <Card className="w-full max-w-3xl border-storefront-border shadow-none">
                <CardContent>
                    <form
                        className="space-y-6"
                        method="POST"
                        action={submitUrl}
                        onSubmit={(event) => {
                            event.preventDefault();

                            if (!hasCategories) return;

                            form.post(submitUrl, {
                                onSuccess: () =>
                                    toast.add({
                                        title: isEditing
                                            ? 'Product updated'
                                            : 'Product created',
                                        type: 'success',
                                    }),
                            });
                        }}
                    >
                        <FieldGroup>
                            <FieldSet className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <Field className="w-full sm:col-span-2">
                                    <FieldLabel htmlFor="name">
                                        Product name
                                    </FieldLabel>
                                    <Input
                                        id="name"
                                        name="name"
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={150}
                                        required
                                    />

                                    {form.errors.name && (
                                        <Error message={form.errors.name} />
                                    )}
                                </Field>

                                <Field className="w-full sm:col-span-2">
                                    <FieldLabel htmlFor="description">
                                        Product description
                                    </FieldLabel>
                                    <Textarea
                                        id="description"
                                        name="description"
                                        value={form.data.description}
                                        onChange={(event) =>
                                            form.setData(
                                                'description',
                                                event.target.value,
                                            )
                                        }
                                        rows={4}
                                    />

                                    {form.errors.description && (
                                        <Error
                                            message={form.errors.description}
                                        />
                                    )}
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="category">
                                        Category
                                    </FieldLabel>
                                    <Select
                                        items={categoryOptions}
                                        value={form.data.category_id}
                                        onValueChange={(value) =>
                                            form.setData(
                                                'category_id',
                                                value ?? '',
                                            )
                                        }
                                    >
                                        <SelectTrigger
                                            id="category"
                                            className="w-full"
                                        >
                                            <SelectValue placeholder="Select a category" />
                                        </SelectTrigger>

                                        <SelectContent
                                            alignItemWithTrigger={false}
                                        >
                                            <SelectGroup>
                                                {categoryOptions.map(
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

                                    {form.errors.category_id && (
                                        <Error
                                            message={form.errors.category_id}
                                        />
                                    )}
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="sku">SKU</FieldLabel>
                                    <Input
                                        id="sku"
                                        name="sku"
                                        value={form.data.sku}
                                        onChange={(event) =>
                                            form.setData(
                                                'sku',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={100}
                                        required
                                    />

                                    {form.errors.sku && (
                                        <Error message={form.errors.sku} />
                                    )}
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="price">
                                        Price (KM)
                                    </FieldLabel>
                                    <Input
                                        type="number"
                                        id="price"
                                        name="price"
                                        min={0.01}
                                        step={0.01}
                                        value={form.data.price}
                                        onChange={(event) =>
                                            form.setData(
                                                'price',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />

                                    {form.errors.price && (
                                        <Error message={form.errors.price} />
                                    )}
                                </Field>

                                <Field>
                                    <FieldLabel htmlFor="available_stock">
                                        Available stock
                                    </FieldLabel>
                                    <Input
                                        type="number"
                                        id="available_stock"
                                        name="available_stock"
                                        min={0}
                                        step={1}
                                        value={form.data.available_stock}
                                        onChange={(event) =>
                                            form.setData(
                                                'available_stock',
                                                event.target.value,
                                            )
                                        }
                                        required
                                    />

                                    {form.errors.available_stock && (
                                        <Error
                                            message={
                                                form.errors.available_stock
                                            }
                                        />
                                    )}
                                </Field>

                                <Field className="w-full sm:col-span-2">
                                    <FieldLabel htmlFor="image">
                                        Picture
                                    </FieldLabel>
                                    <div className="flex items-center gap-3">
                                        {product?.image_path && (
                                            <img
                                                src={`/storage/${product?.image_path}`}
                                                alt=""
                                                className="block w-10 rounded-sm"
                                            />
                                        )}
                                        <Input
                                            id="image"
                                            name="image"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            onChange={(event) =>
                                                form.setData(
                                                    'image',
                                                    event.target.files?.[0] ??
                                                        null,
                                                )
                                            }
                                        />
                                    </div>
                                    {isEditing && !product.image_path && (
                                        <p>This product has no image.</p>
                                    )}
                                    <FieldDescription>
                                        Optional.{' '}
                                        {isEditing && product.image_path && (
                                            <span className="font-bold">
                                                Leave empty to keep the current
                                                image.
                                            </span>
                                        )}{' '}
                                        JPG, PNG, or WebP, up to 2MB.
                                    </FieldDescription>

                                    {form.errors.image && (
                                        <Error message={form.errors.image} />
                                    )}
                                </Field>

                                <Field
                                    orientation="horizontal"
                                    className="items-start sm:col-span-2"
                                >
                                    <Checkbox
                                        id="is_active"
                                        name="is_active"
                                        className="mt-1"
                                        checked={form.data.is_active}
                                        onCheckedChange={(checked) =>
                                            form.setData('is_active', checked)
                                        }
                                    />

                                    <div className="min-w-0 flex-1 space-y-1">
                                        <FieldLabel htmlFor="is_active">
                                            Active product
                                        </FieldLabel>

                                        <FieldDescription>
                                            Active products are visible in the
                                            storefront.
                                        </FieldDescription>

                                        {form.errors.is_active && (
                                            <Error
                                                message={form.errors.is_active}
                                            />
                                        )}
                                    </div>
                                </Field>
                            </FieldSet>
                        </FieldGroup>

                        <div className="mt-6 flex items-center justify-end gap-3 border-t border-storefront-border pt-5">
                            <Link href="/admin/products">Cancel</Link>

                            <Button
                                variant="default"
                                type="submit"
                                disabled={form.processing || !hasCategories}
                                className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-storefront-brand px-4 py-2 text-sm font-medium text-storefront-canvas hover:bg-storefront-brand hover:opacity-90 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-storefront-brand"
                            >
                                {form.processing
                                    ? isEditing
                                        ? 'Saving changes...'
                                        : 'Adding product...'
                                    : isEditing
                                      ? 'Save changes'
                                      : 'Add product'}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </>
    );
}
