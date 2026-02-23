<!-- footer.php -->
<link rel="stylesheet" href="assets/css/theme.css">

<style>
.wpp-footer{
  max-width: 980px;
  margin: 26px auto 20px;
  padding: 0 12px;
}
.footer-card{
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 18px;
  box-shadow: var(--shadow);
  padding: 14px 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}
.footer-left{
  display:flex;
  flex-direction:column;
  gap:4px;
}
.footer-title{
  font-weight: 900;
  color: var(--text);
  font-size: 14px;
}
.footer-sub{
  color: var(--muted);
  font-weight: 800;
  font-size: 12px;
}

.footer-links{
  display:flex;
  gap:10px;
  flex-wrap:wrap;
  align-items:center;
  justify-content:flex-end;
}
.footer-link{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:8px 12px;
  border-radius: 999px;
  border: 1px solid var(--border);
  background: var(--pill);
  color: var(--text);
  text-decoration: none;
  font-weight: 900;
  font-size: 13px;
  transition: transform .12s ease, background .12s ease;
}
.footer-link:hover{
  transform: translateY(-1px);
  background: rgba(127,127,127,.18);
}

.icon{
  width: 18px;
  height: 18px;
  display:inline-block;
}

/* Minimal icons (inline svg inherits currentColor) */
.icon svg{ width:18px; height:18px; display:block; }
</style>

<footer class="wpp-footer">
  <div class="footer-card">

    <div class="footer-left">
      <div class="footer-title">© PANUWICH MOONNIWANG 2026</div>
      <div class="footer-sub">WPP IT Art Gallery • ติดต่อเราได้ทางช่องทางด้านขวา</div>
    </div>

    <div class="footer-links">
      <!-- LINE (placeholder link) -->
      <a class="footer-link" href="https://line.me" target="_blank" rel="noopener">
        <span class="icon" aria-hidden="true">
          <!-- chat bubble icon -->
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M21 11.5c0 4.142-4.03 7.5-9 7.5-1.08 0-2.12-.16-3.08-.46L3 21l1.13-3.37C3.42 16.33 3 14.96 3 13.5 3 9.358 7.03 6 12 6s9 3.358 9 5.5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
          </svg>
        </span>
        LINE
      </a>

      <!-- Facebook (placeholder link) -->
      <a class="footer-link" href="https://facebook.com" target="_blank" rel="noopener">
        <span class="icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M14 8h2V5h-2c-2.21 0-4 1.79-4 4v2H8v3h2v7h3v-7h2.5L16 11h-3V9c0-.552.448-1 1-1Z" fill="currentColor"/>
          </svg>
        </span>
        Facebook
      </a>

      <!-- Instagram (placeholder link) -->
      <a class="footer-link" href="https://instagram.com" target="_blank" rel="noopener">
        <span class="icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5Z" stroke="currentColor" stroke-width="2"/>
            <path d="M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z" stroke="currentColor" stroke-width="2"/>
            <path d="M17.5 6.5h.01" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
          </svg>
        </span>
        Instagram
      </a>

      <!-- Phone (click to call) -->
      <a class="footer-link" href="tel:+66000000000">
        <span class="icon" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none">
            <path d="M6.5 3h3l1 5-2 1c1 3 3 5 6 6l1-2 5 1v3c0 1.1-.9 2-2 2C10.61 19 5 13.39 5 6c0-1.1.9-2 2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
          </svg>
        </span>
        โทร
      </a>
    </div>

  </div>
</footer>
