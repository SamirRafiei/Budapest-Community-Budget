async function postJSON(url, data) {
  const res = await fetch(url, {
    method: "POST",
    headers: {"Content-Type":"application/json"},
    body: JSON.stringify(data)
  });
  return await res.json();
}

document.addEventListener("click", async (e) => {
  const btn = e.target.closest("[data-vote-btn]");
  if (!btn) return;

  e.preventDefault();
  if (btn.disabled) return;

  const projectId = btn.getAttribute("data-project-id");
  btn.disabled = true;

  try {
    const out = await postJSON("api/vote.php", { project_id: projectId });

    if (!out.ok) {
      alert(out.error || "Vote failed");
      btn.disabled = false;
      return;
    }

    // Update count + button label
    const countEl = document.querySelector(`[data-vote-count="${projectId}"]`);
    if (countEl) countEl.textContent = out.vote_count;

    btn.textContent = out.voted ? "Withdraw vote" : "Vote";
    btn.disabled = false;

    // Update remaining
    if (out.remaining_by_category) {
      for (const [cat, val] of Object.entries(out.remaining_by_category)) {
        const el = document.querySelector(`[data-remaining="${cat}"]`);
        if (el) el.textContent = val;
      }
    }
  } catch (err) {
    alert("Network error");
    btn.disabled = false;
  }
});
