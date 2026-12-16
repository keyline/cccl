export default (url) => ({
    copied: false,

    async copy() {
        try {
            await navigator.clipboard.writeText(url);
        } catch {
            // Older phones, and pages without HTTPS.
            const box = this.$refs.link;
            box.focus();
            box.select();
            document.execCommand('copy');
        }
        this.copied = true;
    },
});
