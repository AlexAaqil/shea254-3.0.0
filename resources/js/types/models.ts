export type PaginationLink = {
    url: string | null;
    label: string;
    active?: boolean;
};

export type PaginationMetaShape = {
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
    links?: PaginationLink[];
};

export type Paginated<T = unknown> = {
    data: T[];
    current_page?: number;
    last_page?: number;
    per_page?: number;
    total?: number;
    from?: number;
    to?: number;
    links?: PaginationLink[] | Record<string, unknown>;
    meta?: PaginationMetaShape;
};

export type ProductCategory = {
    id: number;
    title: string;
    slug: string;
    products_count?: number;
};

export type ProductImage = {
    id: number;
    product_id?: number;
    image: string;
    image_url?: string;
};

export type ProductPriceTier = {
    id?: number;
    product_id?: number;
    min_quantity: number;
    price: number | string;
};

export type Product = {
    id: number;
    title: string;
    slug: string;
    product_code?: number;
    featured?: boolean;
    is_visible?: boolean;
    buying_price?: number | string;
    selling_price: number | string;
    discount_price?: number | string | null;
    effective_price?: number | string;
    has_discount?: boolean;
    discount_percentage?: number;
    wholesale_price_applied?: boolean;
    product_measurement?: number | null;
    product_order?: number;
    stock_count?: number;
    safety_stock?: number;
    description?: string | null;
    category_id?: number | null;
    category_title?: string;
    category_slug?: string | null;
    image_url?: string;
    average_rating?: number;
    product_images?: ProductImage[];
    product_category?: ProductCategory | null;
    price_tiers?: ProductPriceTier[];
    priceTiers?: ProductPriceTier[];
};

export type ProductMeasurement = {
    id: number;
    measurement_name: string;
};

export type BlogCategory = {
    id: number;
    title: string;
    slug?: string;
    blogs_count?: number;
};

export type Blog = {
    id: number;
    title: string;
    slug: string;
    content: string;
    image?: string | null;
    image_url?: string | null;
    category_id?: number | null;
    blog_category?: { id: number; title: string } | null;
    created_at?: string;
    updated_at?: string;
};

export type DeliveryLocation = {
    id: number;
    location_name: string;
    delivery_areas?: DeliveryArea[];
    delivery_areas_count?: number;
};

export type DeliveryArea = {
    id: number;
    delivery_location_id: number;
    area_name: string;
    price: number | string;
    delivery_location?: DeliveryLocation;
};

export type OrderDelivery = {
    id?: number;
    order_id?: number;
    full_name: string;
    email: string;
    phone_number: string;
    address: string;
    additional_information?: string | null;
    location: string;
    area: string;
    shipping_cost?: number | string;
    delivery_status?: 'pending' | 'processed';
};

export type Payment = {
    id: number;
    order_id: number;
    payment_gateway: string;
    status: string;
    transaction_reference?: string | null;
    customer_message?: string | null;
    response_code?: string | null;
    response_description?: unknown;
    created_at?: string;
};

export type OrderItem = {
    id: number;
    order_id?: number;
    product_id: number;
    title: string;
    quantity: number;
    buying_price?: number | string;
    selling_price: number | string;
    product?: Product;
};

export type Order = {
    id: number;
    order_number: string;
    total_amount: number | string;
    amount_paid?: number | string | null;
    discount?: number | string;
    payment_method?: string;
    status: string;
    user_id?: number | null;
    created_at?: string;
    updated_at?: string;
    order_delivery?: OrderDelivery | null;
    order_items?: OrderItem[];
    payment?: Payment | null;
    user?: {
        id: number;
        first_name?: string;
        last_name?: string;
        full_name?: string;
        name?: string;
    } | null;
};

export type ProductReview = {
    id: number;
    product_id: number;
    user_id: number;
    rating: number;
    review: string;
    image?: string | null;
    is_visible?: boolean;
    ordering?: number;
    created_at?: string;
    user?: {
        id: number;
        first_name?: string;
        last_name?: string;
        first_name_last?: string;
        full_name?: string;
        email?: string;
        name?: string;
    } | null;
    product?: { id: number; title: string; slug: string } | null;
};

export type CommentMessage = {
    id: number;
    full_name: string;
    email: string;
    phone_number: string;
    message: string;
    created_at?: string;
};

export type UserItem = {
    id: number;
    first_name: string;
    last_name: string;
    name?: string;
    full_name?: string;
    email: string;
    phone?: string | null;
    phone_number?: string | null;
    role?: number;
    user_level?: number;
    role_label?: string;
    status?: number;
    user_status?: boolean;
    status_label?: string;
    is_active?: boolean;
    email_verified?: boolean;
    email_verified_at?: string | null;
    created_at?: string;
};

export type CartItem = {
    product_id: number;
    title: string;
    slug: string;
    image_url: string;
    quantity: number;
    unit_price: number | string;
    subtotal: number | string;
    stock_count: number;
};
