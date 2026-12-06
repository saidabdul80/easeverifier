<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { ref, watch, computed, onBeforeUnmount } from 'vue';

const props = defineProps<{
    user: { name: string; email: string };
    customers?: { data: any[]; links: any; meta: any; current_page: number; last_page: number; per_page: number; total: number };
    filters?: { search?: string; status?: string; page?: number };
}>();

const search = ref<string | null>(props.filters?.search || '');
const currentPage = ref(props.customers?.current_page || 1);
const isSearching = ref(false);
let searchTimer: ReturnType<typeof setTimeout> | undefined;
let cancelPendingVisit: (() => void) | undefined;
let visitVersion = 0;
const creditDialog = ref(false);
const selectedCustomer = ref<any>(null);

const totalPages = computed(() => props.customers?.last_page || 1);

const creditForm = useForm({ amount: 0, description: '', is_bonus: false });

const loadCustomers = (page: number) => {
    const version = ++visitVersion;
    cancelPendingVisit?.();
    cancelPendingVisit = undefined;
    isSearching.value = true;
    router.get('/admin/customers', {
        search: search.value?.trim() || undefined,
        status: props.filters?.status || undefined,
        page,
    }, {
        only: ['customers', 'filters'],
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onCancelToken: (token) => {
            if (version !== visitVersion) {
                token.cancel();
                return;
            }
            cancelPendingVisit = () => token.cancel();
        },
        onSuccess: (response) => {
            if (version === visitVersion) {
                const customers = response.props.customers as { current_page?: number } | undefined;
                currentPage.value = customers?.current_page ?? page;
            }
        },
        onFinish: () => {
            if (version === visitVersion) {
                isSearching.value = false;
                cancelPendingVisit = undefined;
            }
        },
    });
};

watch(search, () => {
    clearTimeout(searchTimer);
    ++visitVersion;
    cancelPendingVisit?.();
    cancelPendingVisit = undefined;
    currentPage.value = 1;
    isSearching.value = true;
    searchTimer = setTimeout(() => loadCustomers(1), 250);
});

const goToPage = (page: number) => {
    clearTimeout(searchTimer);
    loadCustomers(page);
};

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    ++visitVersion;
    cancelPendingVisit?.();
});

const openCreditDialog = (customer: any) => {
    selectedCustomer.value = customer;
    creditDialog.value = true;
};

const submitCredit = () => {
    creditForm.post(`/admin/customers/${selectedCustomer.value.id}/wallet/credit`, {
        onSuccess: () => { creditDialog.value = false; creditForm.reset(); }
    });
};

const impersonateUrl = (customer: any) => `/impersonate/take/${customer.id}`;

const formatCurrency = (amount: number) => new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', minimumFractionDigits: 0 }).format(amount || 0);

const kycStatuses: Record<string, { label: string; color: string; icon: string }> = {
    not_submitted: { label: 'Not submitted', color: 'grey', icon: 'mdi-minus-circle-outline' },
    pending: { label: 'Pending', color: 'warning', icon: 'mdi-clock-outline' },
    approved: { label: 'Approved', color: 'success', icon: 'mdi-check-circle-outline' },
    rejected: { label: 'Rejected', color: 'error', icon: 'mdi-close-circle-outline' },
};
const kycStatus = (status: string) => kycStatuses[status] || kycStatuses.not_submitted;

const headers = [
    { title: 'Customer', key: 'name' },
    { title: 'Company', key: 'company' },
    { title: 'Wallet Balance', key: 'balance' },
    { title: 'Account status', key: 'status' },
    { title: 'KYC Status', key: 'kyc_status' },
    { title: 'Blocked attempts', key: 'blocked_attempts' },
    { title: 'Joined', key: 'created_at' },
    { title: 'Actions', key: 'actions', sortable: false },
];
</script>

<template>
    <Head title="Customers - Admin" />
    <AdminLayout :user="$page.props.auth.user">
        <div class="d-flex align-center mb-6">
            <div>
                <h1 class="text-h4 font-weight-bold mb-1">Customers</h1>
                <p class="text-body-2 text-grey">Manage your platform customers</p>
            </div>
            <v-spacer />
            <v-btn color="primary" prepend-icon="mdi-plus" href="/admin/customers/create">Add Customer</v-btn>
        </div>

        <v-card>
            <v-card-text>
                <v-text-field v-model="search" :loading="isSearching" clearable prepend-inner-icon="mdi-magnify" label="Search customers..." variant="outlined" density="compact" hide-details class="mb-4" style="max-width: 400px;" />

                <v-data-table :headers="headers" :items="customers?.data || []" :items-per-page="-1" :loading="isSearching" loading-text="Loading customers..." hover>
                    <template #item.name="{ item }">
                        <div class="d-flex align-center py-2">
                            <v-avatar color="primary" size="36" class="mr-3">{{ item.name?.charAt(0) || '?' }}</v-avatar>
                            <div>
                                <p class="font-weight-medium mb-0">{{ item.name }}</p>
                                <p class="text-caption text-grey">{{ item.email }}</p>
                            </div>
                        </div>
                    </template>
                    <template #item.company="{ item }">
                        {{ item.customer?.company_name || '-' }}
                    </template>
                    <template #item.balance="{ item }">
                        <span class="font-weight-bold text-primary">{{ formatCurrency(item.wallet?.balance) }}</span>
                    </template>
                    <template #item.status="{ item }">
                        <v-chip :color="item.is_active ? 'success' : 'error'" size="small">{{ item.is_active ? 'Active' : 'Inactive' }}</v-chip>
                    </template>
                    <template #item.kyc_status="{ item }">
                        <v-chip :color="kycStatus(item.kyc_status).color" :prepend-icon="kycStatus(item.kyc_status).icon" variant="tonal" size="small">{{ kycStatus(item.kyc_status).label }}</v-chip>
                    </template>
                    <template #item.blocked_attempts="{ item }">
                        <v-btn v-if="item.blocked_attempts_count" variant="text" color="warning" size="small" :href="`/admin/customers/${item.id}#blocked-attempts`">
                            {{ item.blocked_attempts_count }} blocked
                        </v-btn>
                        <span v-else class="text-grey">0</span>
                        <div v-if="item.last_blocked_at" class="text-caption text-grey">{{ new Date(item.last_blocked_at).toLocaleString() }}</div>
                    </template>
                    <template #item.created_at="{ item }">
                        {{ new Date(item.created_at).toLocaleDateString() }}
                    </template>
                    <template #item.actions="{ item }">
                        <v-btn icon variant="text" size="small" :href="`/admin/customers/${item.id}`"><v-icon>mdi-eye</v-icon></v-btn>
                        <v-btn icon variant="text" size="small" :href="`/admin/customers/${item.id}/edit`"><v-icon>mdi-pencil</v-icon></v-btn>
                        <v-btn icon variant="text" size="small" color="success" @click="openCreditDialog(item)"><v-icon>mdi-wallet-plus</v-icon></v-btn>
                        <v-btn icon variant="text" size="small" color="primary" :href="impersonateUrl(item)"><v-icon>mdi-account-switch</v-icon></v-btn>
                    </template>
                    <template #bottom></template>
                </v-data-table>

                <!-- Server-side Pagination -->
                <div class="d-flex align-center justify-space-between mt-4">
                    <span class="text-caption text-grey">
                        Showing {{ ((customers?.current_page || 1) - 1) * (customers?.per_page || 15) + 1 }}
                        to {{ Math.min((customers?.current_page || 1) * (customers?.per_page || 15), customers?.total || 0) }}
                        of {{ customers?.total || 0 }} results
                    </span>
                    <v-pagination
                        v-model="currentPage"
                        :length="totalPages"
                        :total-visible="7"
                        density="comfortable"
                        @update:model-value="goToPage"
                    />
                </div>
            </v-card-text>
        </v-card>

        <!-- Credit Dialog -->
        <v-dialog v-model="creditDialog" max-width="500">
            <v-card>
                <v-card-title class="d-flex align-center"><v-icon color="success" class="mr-2">mdi-wallet-plus</v-icon>Credit Wallet</v-card-title>
                <v-card-text>
                    <p class="mb-4">Credit wallet for <strong>{{ selectedCustomer?.name }}</strong></p>
                    <v-text-field v-model="creditForm.amount" label="Amount (NGN)" type="number" prepend-inner-icon="mdi-currency-ngn" variant="outlined" class="mb-4" />
                    <v-textarea v-model="creditForm.description" label="Description" variant="outlined" rows="2" class="mb-4" />
                    <v-checkbox v-model="creditForm.is_bonus" label="Credit as bonus" color="primary" />
                </v-card-text>
                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" @click="creditDialog = false">Cancel</v-btn>
                    <v-btn color="success" :loading="creditForm.processing" @click="submitCredit">Credit</v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>
    </AdminLayout>
</template>
