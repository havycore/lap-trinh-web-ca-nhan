function escapeHTML(value) {
  return String(value)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

class CrudForm {
  constructor(app) {
    this.app = app;
    this.search = "";
    this.topic = "ALL";
    this.editId = null;
    this.el = document.getElementById("view-crud");
  }

  // Đồng bộ dữ liệu với máy chủ
  async syncQuestions() {
    const response = await fetch("./save_questions.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json"
      },
      body: JSON.stringify({
        questions: this.app.questions
      })
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(
        result.message || "Không thể đồng bộ dữ liệu."
      );
    }
  }

  render() {
    const rows = this.app.questions.filter(q =>
      (this.topic === "ALL" || q.topic === this.topic) &&
      q.q.toLowerCase().includes(this.search.toLowerCase())
    );

    const ed = this.app.questions.find(
      q => q.id === this.editId
    ) || {
      topic: "Lập trình Web",
      q: "",
      a: "",
      b: "",
      c: "",
      d: "",
      ans: "A",
      note: ""
    };

    this.el.innerHTML = `
      <div class="card">
        <h2 style="margin:0 0 14px;">
          Quản lý ngân hàng câu hỏi (CRUD)
        </h2>

        <div class="crud-grid">
          <div>

            <div style="display:flex;gap:8px;margin-bottom:12px;">
              <input id="sQ"
                value="${escapeHTML(this.search)}"
                placeholder="Tìm câu hỏi..."
                style="flex:1;padding:9px 12px;border:1px solid var(--line);border-radius:8px;" />

              <select id="sT"
                style="width:170px;padding:9px 12px;border:1px solid var(--line);border-radius:8px;">

                <option value="ALL" ${this.topic === "ALL" ? "selected" : ""}>
                  Tất cả chủ đề
                </option>

                ${["Lập trình Web", "Cơ sở dữ liệu", "Mạng máy tính", "Cấu trúc dữ liệu"]
                  .map(t => `
                    <option value="${t}" ${this.topic === t ? "selected" : ""}>
                      ${t}
                    </option>
                  `).join("")}

              </select>
            </div>

            <table>
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Chủ đề</th>
                  <th>Câu hỏi</th>
                  <th>Đ/A</th>
                  <th></th>
                </tr>
              </thead>

              <tbody>
                ${rows.map(q => `
                  <tr>
                    <td>#${q.id}</td>
                    <td>${escapeHTML(q.topic)}</td>
                    <td>${escapeHTML(q.q)}</td>
                    <td><b>${escapeHTML(q.ans)}</b></td>
                    <td>
                      <button type="button"
                        class="btn btn-ghost"
                        style="padding:4px 8px;font-size:12px;"
                        data-e="${q.id}">
                        Sửa
                      </button>

                      <button type="button"
                        class="btn btn-danger"
                        style="padding:4px 8px;font-size:12px;"
                        data-d="${q.id}">
                        Xóa
                      </button>
                    </td>
                  </tr>
                `).join("")}
              </tbody>
            </table>

          </div>

          <form id="fCrud" novalidate
            style="border:1px solid var(--line);border-radius:10px;padding:16px;background:var(--bg);">

            <h3 style="margin:0 0 12px;">
              ${this.editId ? "Sửa #" + this.editId : "Thêm câu hỏi"}
            </h3>

            <div class="field">
              <label>Chủ đề</label>
              <select id="cTopic">
                ${["Lập trình Web", "Cơ sở dữ liệu", "Mạng máy tính", "Cấu trúc dữ liệu"]
                  .map(t => `
                    <option ${ed.topic === t ? "selected" : ""}>
                      ${t}
                    </option>
                  `).join("")}
              </select>
            </div>

            <div class="field">
              <label>Câu hỏi</label>
              <textarea id="cQ" rows="2" required>${escapeHTML(ed.q)}</textarea>
            </div>

            <div class="field">
              <label>Đáp án A</label>
              <input id="cA" value="${escapeHTML(ed.a)}" required />
            </div>

            <div class="field">
              <label>Đáp án B</label>
              <input id="cB" value="${escapeHTML(ed.b)}" required />
            </div>

            <div class="field">
              <label>Đáp án C</label>
              <input id="cC" value="${escapeHTML(ed.c)}" required />
            </div>

            <div class="field">
              <label>Đáp án D</label>
              <input id="cD" value="${escapeHTML(ed.d)}" required />
            </div>

            <div class="field">
              <label>Đáp án đúng</label>
              <select id="cAns">
                ${["A", "B", "C", "D"].map(k => `
                  <option ${ed.ans === k ? "selected" : ""}>
                    ${k}
                  </option>
                `).join("")}
              </select>
            </div>

            <div style="display:flex;gap:8px;">
              <button class="btn btn-navy" style="flex:1;">
                Lưu
              </button>

              ${this.editId ? `
                <button type="button" class="btn btn-ghost" id="cancelE">
                  Hủy
                </button>
              ` : ""}
            </div>

          </form>
        </div>
      </div>
    `;

    // Tìm kiếm
    this.el.querySelector("#sQ").oninput = e => {
      this.search = e.target.value;
      this.render();
    };

    // Lọc chủ đề
    this.el.querySelector("#sT").onchange = e => {
      this.topic = e.target.value;
      this.render();
    };

    // Chọn câu hỏi để sửa
    this.el.querySelectorAll("[data-e]").forEach(b => {
      b.onclick = () => {
        this.editId = Number(b.dataset.e);
        this.render();
      };
    });

    // Xóa câu hỏi
    this.el.querySelectorAll("[data-d]").forEach(b => {
      b.onclick = async () => {
        const id = Number(b.dataset.d);

        if (!confirm("Bạn có chắc muốn xóa câu hỏi này?")) {
          return;
        }

        const oldQuestions = [...this.app.questions];

        this.app.questions = this.app.questions.filter(
          q => q.id !== id
        );

        if (this.editId === id) {
          this.editId = null;
        }

        try {
          await this.syncQuestions();
          this.app.saveQuestions();
          this.render();
        } catch (error) {
          this.app.questions = oldQuestions;
          alert(error.message);
          this.render();
        }
      };
    });

    // Hủy sửa
    this.el.querySelector("#cancelE")?.addEventListener("click", () => {
      this.editId = null;
      this.render();
    });

    // Tạo vị trí hiển thị lỗi
    const fields = ["topic", "q", "a", "b", "c", "d", "ans"];

    fields.forEach(name => {
      const selector = {
        topic: "#cTopic",
        q: "#cQ",
        a: "#cA",
        b: "#cB",
        c: "#cC",
        d: "#cD",
        ans: "#cAns"
      };

      const input = this.el.querySelector(selector[name]);

      const error = document.createElement("div");
      error.id = "err-" + name;
      error.style.color = "red";
      error.style.fontSize = "13px";
      error.style.marginBottom = "5px";

      input.insertAdjacentElement("afterend", error);
    });

    // Lưu câu hỏi
    this.el.querySelector("#fCrud").onsubmit = async e => {
      e.preventDefault();

      fields.forEach(name => {
        this.el.querySelector("#err-" + name).textContent = "";
      });

      const data = {
        topic: this.el.querySelector("#cTopic").value,
        q: this.el.querySelector("#cQ").value,
        a: this.el.querySelector("#cA").value,
        b: this.el.querySelector("#cB").value,
        c: this.el.querySelector("#cC").value,
        d: this.el.querySelector("#cD").value,
        ans: this.el.querySelector("#cAns").value
      };

      try {
        // Kiểm tra dữ liệu bằng PHP
        const response = await fetch("./validate_question.php", {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify(data)
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
          const errors = result.errors || {};

          Object.keys(errors).forEach(name => {
            const error = this.el.querySelector("#err-" + name);

            if (error) {
              error.textContent = errors[name];
            } else if (name === "form") {
              alert(errors[name]);
            }
          });

          return;
        }

        const newData = {
          ...result.data,
          note: "Đã lưu từ CRUD."
        };

        const oldQuestions = [...this.app.questions];

        if (this.editId !== null) {
          this.app.questions = this.app.questions.map(q =>
            q.id === this.editId
              ? { ...q, ...newData }
              : q
          );

          this.editId = null;

        } else {
          const newId = this.app.questions.length
            ? Math.max(...this.app.questions.map(q => q.id)) + 1
            : 1;

          this.app.questions.push({
            id: newId,
            ...newData
          });
        }

        // Đồng bộ với máy chủ
        await this.syncQuestions();

        this.app.saveQuestions();
        this.render();

      } catch (error) {
        alert("Không thể lưu hoặc đồng bộ dữ liệu: " + error.message);
        console.error(error);
      }
    };
  }
}