class QuizForm {
  constructor(app) {
    this.app = app;
    this.el = document.getElementById("view-quiz");
    this.quizSet = [];
    this.idx = 0;
    this.answers = {};
    this.secLeft = 900;
    this.timer = null;
    this.submitting = false;
  }

  // Bắt đầu bài thi
  start() {
    clearInterval(this.timer);

    const pool = this.app.questions.filter(
      q => q.topic === this.app.config.topic
    );

    this.quizSet = pool.slice(
      0,
      Math.min(this.app.config.count, pool.length)
    );

    if (this.quizSet.length === 0) {
      this.el.innerHTML = `
        <div class="card">
          <h3>Chưa có câu hỏi</h3>
          <p>Chủ đề này hiện chưa có câu hỏi nào.</p>
        </div>
      `;
      return;
    }

    this.idx = 0;
    this.answers = {};
    this.submitting = false;
    this.secLeft = this.app.config.duration * 60;

    this.startTimer();
    this.render();
  }

  // Khởi động đồng hồ
  startTimer() {
    clearInterval(this.timer);

    this.timer = setInterval(() => {
      this.secLeft--;

      const clock = document.getElementById("clock");

      if (clock) {
        clock.textContent = this.fmt(this.secLeft);
      }

      if (this.secLeft <= 0) {
        clearInterval(this.timer);
        this.submit();
      }
    }, 1000);
  }

  // Định dạng thời gian
  fmt(s) {
    const n = Math.max(0, s);

    return `${String(Math.floor(n / 60)).padStart(2, "0")}:${String(n % 60).padStart(2, "0")}`;
  }

  // Hiển thị câu hỏi
  render() {

    // Kiểm tra danh sách câu hỏi trước khi hiển thị
    if (
      !this.quizSet.length ||
      this.idx < 0 ||
      this.idx >= this.quizSet.length
    ) {
      this.el.innerHTML = `
        <div class="card">
          <p>Chưa có bài thi nào được bắt đầu.</p>
        </div>
      `;
      return;
    }

    const q = this.quizSet[this.idx];
    const picked = this.answers[q.id] || "";

    const pct = Math.round(
      ((this.idx + 1) / this.quizSet.length) * 100
    );

    this.el.innerHTML = `
      <div class="card">

        <div class="quiz-head">
          <div>
            <strong>${this.app.config.topic}</strong>
            · <span id="clock">${this.fmt(this.secLeft)}</span>
          </div>

          <button type="button" class="btn btn-navy" id="submitQuiz">
            Nộp bài
          </button>
        </div>

        <div class="progress">
          <div style="width:${pct}%"></div>
        </div>

        <div class="quiz-grid">

          <div>
            <div style="color:var(--muted);font-size:13px;margin-bottom:6px;">
              Câu ${this.idx + 1} / ${this.quizSet.length}
            </div>

            <h3 style="margin:0 0 16px;">${q.q}</h3>

            ${["A", "B", "C", "D"].map(k => `
              <div class="opt ${picked === k ? "active" : ""}" data-k="${k}">
                <strong>${k}.</strong>
                <span>${q[k.toLowerCase()]}</span>
              </div>
            `).join("")}

            <div style="display:flex;justify-content:space-between;margin-top:18px;">

              <button type="button" class="btn btn-ghost" id="prevQ"
                ${this.idx === 0 ? "disabled" : ""}>
                ← Câu trước
              </button>

              <button type="button" class="btn btn-navy" id="nextQ">
                ${this.idx === this.quizSet.length - 1
                  ? "Hoàn tất"
                  : "Câu tiếp →"}
              </button>

            </div>
          </div>

          <aside class="sheet">
            <strong>Phiếu trả lời</strong>

            <div class="sheet-grid">
              ${this.quizSet.map((it, i) => `
                <button type="button"
                  class="${i === this.idx ? "now" : (this.answers[it.id] ? "done" : "")}"
                  data-i="${i}">
                  ${i + 1}
                </button>
              `).join("")}
            </div>

            <div style="font-size:12.5px;color:var(--muted);">
              Đã làm: ${Object.keys(this.answers).length}/${this.quizSet.length}
            </div>
          </aside>

        </div>
      </div>
    `;

    // Chọn đáp án
    this.el.querySelectorAll(".opt").forEach(o => {
      o.onclick = () => {
        if (this.submitting) return;

        this.answers[q.id] = o.dataset.k;
        this.render();
      };
    });

    // Chọn câu hỏi trong phiếu trả lời
    this.el.querySelectorAll(".sheet-grid button").forEach(b => {
      b.onclick = () => {
        if (this.submitting) return;

        this.idx = Number(b.dataset.i);
        this.render();
      };
    });

    // Câu trước
    this.el.querySelector("#prevQ").onclick = () => {
      if (this.idx > 0 && !this.submitting) {
        this.idx--;
        this.render();
      }
    };

    // Câu tiếp theo
    this.el.querySelector("#nextQ").onclick = () => {
      if (this.submitting) return;

      if (this.idx < this.quizSet.length - 1) {
        this.idx++;
        this.render();
      } else {
        this.submit();
      }
    };

    // Nộp bài
    this.el.querySelector("#submitQuiz").onclick = () => {
      this.submit();
    };
  }

  // Đồng bộ ngân hàng câu hỏi với PHP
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
        result.message || "Không thể đồng bộ câu hỏi."
      );
    }
  }

  // Nộp bài và nhận kết quả từ PHP
  async submit() {
    if (this.submitting || !this.quizSet.length) {
      return;
    }

    this.submitting = true;
    clearInterval(this.timer);

    const submitButton = this.el.querySelector("#submitQuiz");

    if (submitButton) {
      submitButton.disabled = true;
      submitButton.textContent = "Đang nộp...";
    }

    const answers = {};

    this.quizSet.forEach(q => {
      answers[q.id] = this.answers[q.id] || "";
    });

    try {
      // Đồng bộ ngân hàng câu hỏi
      await this.syncQuestions();

      // Gửi bài làm đến PHP
      const response = await fetch("./process.php", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify({
          questionIds: this.quizSet.map(q => q.id),
          answers: answers
        })
      });

      const result = await response.json();

      if (!response.ok || !result.success) {
        throw new Error(
          result.message || "Không thể nộp bài."
        );
      }

      // Tạo kết quả từng câu
      const details = this.quizSet.map(q => ({
        ...q,
        pick: answers[q.id],
        ok: result.details[q.id]
      }));

      // Lưu kết quả
      this.app.setResult({
        total: result.total,
        correct: result.correct,
        wrong: result.wrong,
        pct: result.percent,
        details: details
      });

      this.submitting = false;
      this.app.go("result");

    } catch (error) {
      alert(error.message);

      this.submitting = false;

      if (submitButton) {
        submitButton.disabled = false;
        submitButton.textContent = "Nộp bài";
      }

      if (this.secLeft > 0) {
        this.startTimer();
      }
    }
  }
}