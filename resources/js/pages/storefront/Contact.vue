<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Mail, MessageCircle, PhoneCall } from '@lucide/vue';
import { useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';

defineProps<{
    phone_number?: string | null;
    email?: string | null;
}>();

const form = useForm({
    full_name: '',
    email: '',
    phone_number: '',
    message: '',
});

const submit = () => {
    form.post('/contact', {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};
</script>

<template>
    <Head title="Contact Us" />

    <section class="bg-muted/40 py-12">
        <div class="mx-auto max-w-7xl px-4 lg:px-8">
            <h1 class="text-3xl font-bold tracking-tight">Contact us</h1>
            <p class="text-muted-foreground mt-2">
                We would love to hear from you. Send us a message and we will
                get back to you soon.
            </p>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 lg:px-8">
        <div class="grid gap-8 lg:grid-cols-3">
            <div class="space-y-4">
                <Card>
                    <CardContent class="flex items-start gap-3 p-5">
                        <PhoneCall class="text-primary mt-0.5 h-5 w-5" />
                        <div>
                            <p class="font-medium">Call or WhatsApp</p>
                            <a
                                :href="`tel:${phone_number || ''}`"
                                class="text-muted-foreground text-sm hover:underline"
                            >
                                {{ phone_number || 'Available on request' }}
                            </a>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="flex items-start gap-3 p-5">
                        <Mail class="text-primary mt-0.5 h-5 w-5" />
                        <div>
                            <p class="font-medium">Email</p>
                            <a
                                :href="`mailto:${email || ''}`"
                                class="text-muted-foreground text-sm hover:underline"
                            >
                                {{ email || 'info@shea254.co.ke' }}
                            </a>
                        </div>
                    </CardContent>
                </Card>
                <Card>
                    <CardContent class="flex items-start gap-3 p-5">
                        <MessageCircle class="text-primary mt-0.5 h-5 w-5" />
                        <div>
                            <p class="font-medium">Response time</p>
                            <p class="text-muted-foreground text-sm">
                                We usually reply within one business day.
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div class="lg:col-span-2">
                <Card>
                    <CardContent class="p-6">
                        <form class="grid gap-4" @submit.prevent="submit">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="grid gap-2">
                                    <Label for="full_name" class="required"
                                        >Full name</Label
                                    >
                                    <Input
                                        id="full_name"
                                        v-model="form.full_name"
                                        name="full_name"
                                        placeholder="Jane Doe"
                                        required
                                    />
                                    <InputError
                                        :message="form.errors.full_name"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="email" class="required"
                                        >Email address</Label
                                    >
                                    <Input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        name="email"
                                        placeholder="jane@example.com"
                                        required
                                    />
                                    <InputError :message="form.errors.email" />
                                </div>
                            </div>
                            <div class="grid gap-2">
                                <Label for="phone_number" class="required"
                                    >Phone number</Label
                                >
                                <Input
                                    id="phone_number"
                                    v-model="form.phone_number"
                                    type="tel"
                                    name="phone_number"
                                    placeholder="254712345678"
                                    required
                                />
                                <InputError
                                    :message="form.errors.phone_number"
                                />
                            </div>
                            <div class="grid gap-2">
                                <Label for="message" class="required"
                                    >Message</Label
                                >
                                <Textarea
                                    id="message"
                                    v-model="form.message"
                                    name="message"
                                    rows="5"
                                    placeholder="How can we help you?"
                                    required
                                />
                                <InputError :message="form.errors.message" />
                            </div>
                            <div>
                                <Button
                                    type="submit"
                                    :disabled="form.processing"
                                >
                                    <Spinner v-if="form.processing" />
                                    Send message
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    </section>
</template>
