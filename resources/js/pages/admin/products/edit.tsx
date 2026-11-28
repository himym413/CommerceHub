import ProductForm from '@/components/admin/products/product-form';
import AdminLayout from '@/layouts/admin-layout';
import { CategoryOption, Product } from '@/types/product';

type EditProductsProps = {
    product: Product;
    categories: CategoryOption[];
};

export default function EditProduct({
    product,
    categories,
}: EditProductsProps) {
    return (
        <AdminLayout title="Edit product" subtitle="Update product details.">
            <ProductForm product={product} categories={categories} />
        </AdminLayout>
    );
}
