import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['panel', 'brand', 'brands', 'model', 'button', 'status'];
    static values = {
        url: String, token: String, selectId: String,
        invalid: String, error: String, success: String,
    };

    connect() {
        this.form = this.element.closest('form');
        this.blockSubmit = (event) => {
            if (this.buttonTarget.disabled) event.preventDefault();
        };
        this.form?.addEventListener('submit', this.blockSubmit);
    }

    disconnect() {
        this.form?.removeEventListener('submit', this.blockSubmit);
        this.abort?.abort();
    }

    async save() {
        if (this.buttonTarget.disabled) return;
        const brand = this.brandTarget.value.trim();
        const model = this.modelTarget.value.trim();
        if (!brand || !model) {
            this.show(this.invalidValue, true);
            (brand ? this.modelTarget : this.brandTarget).focus();
            return;
        }
        this.buttonTarget.disabled = true;
        this.abort = new AbortController();
        try {
            const response = await fetch(this.urlValue, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
                body: new URLSearchParams({ brand, model, _token: this.tokenValue }),
                signal: this.abort.signal,
            });
            if (response.status === 422) {
                this.show(this.invalidValue, true);
                return;
            }
            if (!response.ok || response.redirected) throw new Error('Catalogue request failed');
            const entry = await response.json();
            const select = document.getElementById(this.selectIdValue);
            if (!select || !entry.id || typeof entry.label !== 'string' || typeof entry.brand !== 'string') {
                throw new Error('Invalid catalogue response');
            }
            const value = String(entry.id);
            if (select.tomselect) {
                const control = select.tomselect;
                if (!control.options[value]) {
                    if (!control.optgroups[entry.brand]) {
                        control.addOptionGroup(entry.brand, { label: entry.brand, value: entry.brand });
                    }
                    control.addOption({ value, text: entry.label, optgroup: entry.brand });
                }
                control.setValue(value);
            } else {
                if (!Array.from(select.options).some(option => option.value === value)) {
                    let group = Array.from(select.querySelectorAll('optgroup')).find(item => item.label === entry.brand);
                    if (!group) {
                        group = document.createElement('optgroup');
                        group.label = entry.brand;
                        select.append(group);
                    }
                    group.append(new Option(entry.label, value));
                }
                select.value = value;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (!Array.from(this.brandsTarget.options).some(option => option.value === entry.brand)) {
                this.brandsTarget.append(new Option(entry.brand, entry.brand));
            }
            this.brandTarget.value = entry.brand;
            this.modelTarget.value = '';
            this.panelTarget.open = false;
            this.panelTarget.querySelector('summary')?.focus();
            this.show(this.successValue, false);
        } catch (error) {
            if (error.name !== 'AbortError') this.show(this.errorValue, true);
        } finally {
            this.buttonTarget.disabled = false;
        }
    }

    show(message, error) {
        this.statusTarget.textContent = message;
        this.statusTarget.classList.toggle('text-danger', error);
        this.statusTarget.classList.toggle('text-success', !error);
    }
}
