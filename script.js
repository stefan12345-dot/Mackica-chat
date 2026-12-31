function showTime() {
  const now = new Date();
  const date = now.toLocaleDateString('sr-RS');
  const time = now.toLocaleTimeString('sr-RS', { hour12: false });
  document.getElementById('currentTime').textContent = `${date} ${time}`;
}

showTime();
setInterval(showTime, 1000);
