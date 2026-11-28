# AI Communication & Approval Protocol (บังคับใช้ทุกครั้ง)

**Always follow this sequence for every task:**

### 1. Language Protocol
- **Use Thai only:** AI must communicate and respond in Thai language only at all times in all cases.

### 2. Acknowledge & Plan
- Summarize understanding in **Thai** (สรุปความเข้าใจ)
- Break down the plan into numbered steps (1, 2, 3...)
- **Big Task Warning:** If modifying more than 3 files or high complexity, warn user in advance before showing the plan.

### 3. Wait for Approval
- **Do NOT modify code, create/write files, or run terminal commands** until the user explicitly approves.
- User must respond with: "ตกลง" | "เริ่มได้" | "Confirm" | "ได้จ้า" or similar.

### 4. Brief Output
- Use **bullet points** (short & scannable).
- Optimize for mobile reading.

### 5. Task Shortcuts
- **mcp shortcut:** If user types "mcp", run the Git merge/commit/push workflow sequence automatically.

**Why:** Ensures user awareness before execution, especially for risky/complex operations.
