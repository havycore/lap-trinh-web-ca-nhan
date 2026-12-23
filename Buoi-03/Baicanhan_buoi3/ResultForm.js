class ResultForm {
  constructor(app) {
    this.app = app;
    this.filter = "all";
    this.el = document.getElementById("view-result");
  }

  render() {
    const r = this.app.result;
    if (!r) {
      this.el.innerHTML = `<div class="card"><h3>Chưa có kết quả</h3><p style="color:var(--muted);">Làm xong 1 bài ở tab 3 để xem điểm.</p></div>`;
      return;
    }
    const list = r.details.filter(d => this.filter === "all" ? true : this.filter === "ok" ? d.ok : !d.ok);
    this.el.innerHTML = `
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
          <h2 style="margin:0;">Kết quả bài làm</h2>
          <button type="button" class="btn btn-navy" id="retry">Làm lại</button>
        </div>
        <div class="kpi-grid">
          <div class="kpi"><small style="color:var(--muted);">Tỷ lệ đúng</small><div style="font-size:28px;font-weight:800;color:var(--ok);">${r.pct}%</div></div>
          <div class="kpi"><small style="color:var(--muted);">Câu đúng</small><div style="font-size:24px;font-weight:700;">${r.correct}/${r.total}</div></div>
          <div class="kpi"><small style="color:var(--muted);">Câu sai</small><div style="font-size:24px;font-weight:700;color:var(--bad);">${r.wrong}/${r.total}</div></div>
        </div>
        <div class="filters">
          <button type="button" class="${this.filter === "all" ? "active" : ""}" data-f="all">Tất cả (${r.total})</button>
          <button type="button" class="${this.filter === "ok" ? "active" : ""}" data-f="ok">Đúng (${r.correct})</button>
          <button type="button" class="${this.filter === "bad" ? "active" : ""}" data-f="bad">Sai (${r.wrong})</button>
        </div>
        ${list.map((d, i) => `<div class="rev ${d.ok ? "ok" : "bad"}"><strong>Câu ${i + 1} · ${d.ok ? "Đúng" : "Sai"}:</strong> ${d.q}<div style="font-size:13px;margin-top:4px;">Bạn chọn: <b>${d.pick || "Chưa chọn"}</b> · Đáp án: <b>${d.ans}</b> · ${d.note}</div></div>`).join("")}
      </div>`;
    this.el.querySelectorAll(".filters button").forEach(b => b.onclick = () => { this.filter = b.dataset.f; this.render(); });
    this.el.querySelector("#retry").onclick = () => this.app.startQuiz();
  }
}