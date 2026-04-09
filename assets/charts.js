function drawBarChart(canvasId, labels, values) {
  const c = document.getElementById(canvasId);
  if (!c) return;
  const ctx = c.getContext("2d");
  const w = c.width, h = c.height;

  ctx.clearRect(0,0,w,h);

  const pad = 30;
  const maxV = Math.max(1, ...values);
  const barW = (w - pad*2) / Math.max(1, values.length);

  // axes
  ctx.beginPath();
  ctx.moveTo(pad, pad);
  ctx.lineTo(pad, h-pad);
  ctx.lineTo(w-pad, h-pad);
  ctx.stroke();

  values.forEach((v, i) => {
    const x = pad + i * barW + 8;
    const barH = (h - pad*2) * (v / maxV);
    const y = (h - pad) - barH;

    ctx.fillRect(x, y, Math.max(10, barW - 16), barH);

    ctx.font = "12px system-ui";
    ctx.fillText(String(v), x, y - 6);

    // label (trim)
    const lab = labels[i].length > 16 ? labels[i].slice(0,16) + "…" : labels[i];
    ctx.fillText(lab, x, h - 10);
  });
}
