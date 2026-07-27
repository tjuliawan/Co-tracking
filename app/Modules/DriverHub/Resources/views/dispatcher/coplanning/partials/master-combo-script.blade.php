{{--
    Dipakai bareng oleh formats/index.blade.php (grid edit per baris) dan
    show.blade.php (modal "Rencanakan" bulk-assign) — extract ke sini
    supaya tidak duplikat & tetap konsisten kalau salah satu diubah.
--}}
<script>
    function masterCombo(all, initId, initLabel) {
        return {
            q: initLabel || '',
            open: false,
            selectedId: initId || '',
            selectedLabel: initLabel || '',
            all: all,
            dropdownTop: 0,
            dropdownLeft: 0,
            get filtered() {
                const s = this.q.trim().toLowerCase();
                if (!s) return this.all.slice(0, 50);
                return this.all.filter(d => d.label.toLowerCase().includes(s)).slice(0, 50);
            },
            openDropdown(el) {
                const r = el.getBoundingClientRect();
                this.dropdownTop = r.bottom + 4;
                this.dropdownLeft = r.left;
                this.open = true;
            },
            pick(d) {
                this.selectedId = d.id;
                this.selectedLabel = d.label;
                this.q = d.label;
                this.open = false;
            },
        };
    }
</script>
