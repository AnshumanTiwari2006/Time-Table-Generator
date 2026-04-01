class DataTable {
  constructor(options) {
    this.options = { pageSize: 25, ...options };
    this.data = [];
    this.filtered = [];
    this.sortCol = null;
    this.sortDir = 'asc';
    this.page = 1;
    this.container = document.getElementById(options.containerId);
    this._buildDOM();
  }

  load(data) {
    this.data = data;
    this.page = 1;
    this._filter();
  }

  _buildDOM() {
    this.container.innerHTML = `
      <input type="text" class="form-input" style="margin-bottom:12px" placeholder="${this.options.searchPlaceholder || 'Search...'}" />
      <div class="data-table-wrapper">
        <table class="data-table">
          <thead><tr>${this.options.columns.map(c => `<th data-key="${c.key}">${c.label}</th>`).join('')}</tr></thead>
          <tbody></tbody>
        </table>
      </div>
      <div class="top-bar" style="margin-top:12px">
        <span class="page-info" style="font-size:12px;color:var(--text-secondary)"></span>
        <div style="display:flex;gap:4px">
          <button class="btn btn-sm" id="pg-prev">←</button>
          <button class="btn btn-sm" id="pg-next">→</button>
        </div>
      </div>
    `;
    this.searchInput = this.container.querySelector('input');
    this.tbody = this.container.querySelector('tbody');
    this.pageInfo = this.container.querySelector('.page-info');

    this.searchInput.addEventListener('input', () => { this.page = 1; this._filter(); });
    this.container.querySelector('#pg-prev').addEventListener('click', () => { if (this.page > 1) { this.page--; this._render(); } });
    this.container.querySelector('#pg-next').addEventListener('click', () => { if (this.page < this._totalPages()) { this.page++; this._render(); } });
  }

  _filter() {
    const q = this.searchInput.value.toLowerCase();
    this.filtered = q ? this.data.filter(row => Object.values(row).some(v => String(v).toLowerCase().includes(q))) : [...this.data];
    this._render();
  }

  _render() {
    const start = (this.page - 1) * this.options.pageSize;
    const pageData = this.filtered.slice(start, start + this.options.pageSize);
    this.tbody.innerHTML = pageData.map(row => this.options.rowRenderer(row)).join('');
    this.pageInfo.textContent = `Showing ${pageData.length} of ${this.filtered.length} entries`;
    this._attachEvents();
  }

  _totalPages() { return Math.ceil(this.filtered.length / this.options.pageSize); }

  _attachEvents() {
    this.tbody.querySelectorAll('[data-edit]').forEach(btn => btn.onclick = () => this.options.onEdit(btn.dataset.edit));
    this.tbody.querySelectorAll('[data-delete]').forEach(btn => btn.onclick = () => this.options.onDelete(btn.dataset.delete));
  }
}
