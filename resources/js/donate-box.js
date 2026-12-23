export default ({ createUrl, captureUrl, presets, min, max, votesPerDollar, votingEnabled, demo }) => ({
    amount: null,
    customAmount: '',
    error: '',
    busy: false,

    init() {
        if (demo) return;

        if (!window.paypal) {
            this.error = 'Payment is not working right now. Please try again later.';
            return;
        }

        window.paypal.Buttons({
            style: { layout: 'vertical', shape: 'rect', label: 'paypal', height: 52 },
            createOrder: async () => {
                this.error = '';
                const amount = this.selectedAmount();
                if (!Number.isInteger(amount) || amount < min || amount > max) {
                    this.error = `Choose a whole-dollar amount from $${min.toLocaleString()} to $${max.toLocaleString()}.`;
                    throw new Error(this.error);
                }

                this.busy = true;
                try {
                    const response = await this.post(createUrl, { amount });
                    return response.id;
                } catch (error) {
                    this.error = error.message;
                    throw error;
                } finally {
                    this.busy = false;
                }
            },
            onApprove: async ({ orderID }) => {
                this.busy = true;
                this.error = '';
                try {
                    const response = await this.post(captureUrl, { order_id: orderID });
                    if (response.status === 'failed' || !response.url) {
                        this.error = response.message || 'PayPal did not complete the payment. Please try again.';
                        return;
                    }
                    window.location.assign(response.url);
                } catch (error) {
                    this.error = error.message;
                } finally {
                    this.busy = false;
                }
            },
            onCancel: () => { this.busy = false; },
            onError: () => {
                if (!this.error) this.error = 'We could not confirm the payment. Please check PayPal or contact us before trying again.';
                this.busy = false;
            },
        }).render(this.$refs.buttons);
    },

    async demoPay() {
        this.error = '';
        const amount = this.selectedAmount();
        if (!Number.isInteger(amount) || amount < min || amount > max) {
            this.error = `Choose a whole-dollar amount from $${min.toLocaleString()} to $${max.toLocaleString()}.`;
            return;
        }

        this.busy = true;
        try {
            const order = await this.post(createUrl, { amount });
            const result = await this.post(captureUrl, { order_id: order.id });
            window.location.assign(result.url);
        } catch (error) {
            this.error = error.message;
            this.busy = false;
        }
    },

    choose(amount) {
        this.amount = amount;
        this.customAmount = '';
        this.error = '';
    },

    useCustom() {
        this.amount = null;
        this.error = '';
    },

    selectedAmount() {
        return this.amount ?? Number(this.customAmount);
    },

    votes() {
        return this.selectedAmount() * votesPerDollar;
    },

    async post(url, body) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(body),
        });
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const validation = data.errors ? Object.values(data.errors).flat()[0] : null;
            throw new Error(validation || data.message || 'Payment is not working right now. Please try again.');
        }

        return data;
    },
});
