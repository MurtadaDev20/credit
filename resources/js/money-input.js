const digitsOnly = (text) =>
    String(text ?? '')
        .replace(/[٠-٩]/g, (digit) => digit.charCodeAt(0) - 0x0660)
        .replace(/[۰-۹]/g, (digit) => digit.charCodeAt(0) - 0x06f0)
        .replace(/\D/g, '')
        .replace(/^0+(?=\d)/, '');

const withCommas = (digits) => digits.replace(/\B(?=(\d{3})+$)/g, ',');

/** Shows 50,000 while the Livewire property keeps 50000. */
const moneyInput = (model, live) => ({
    model,

    init() {
        this.$watch('model', () => this.show());
        this.show();
    },

    show() {
        const text = withCommas(digitsOnly(this.model));

        if (this.$el.value !== text) {
            this.$el.value = text;
        }
    },

    type() {
        const input = this.$el;
        const digitsAfterCaret = digitsOnly('1' + input.value.slice(input.selectionEnd)).length - 1;
        const digits = digitsOnly(input.value);
        const text = withCommas(digits);

        let caret = text.length;
        for (let left = digitsAfterCaret; left > 0 && caret > 0; caret--) {
            if (text[caret - 1] !== ',') left--;
        }

        input.value = text;
        input.setSelectionRange(caret, caret);
        this.model = digits;
    },

    send() {
        if (live) this.$wire.$commit();
    },
});

document.addEventListener('alpine:init', () => window.Alpine.data('moneyInput', moneyInput));
