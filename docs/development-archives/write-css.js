const fs = require('fs');
const css = `/* dashboard.css - component utilities (Indigo + Slate theme) */

/* - Animations - */
@keyframes uncp-fade-in-up {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
}
@keyframes uncp-slide-right {
    from { opacity: 0; transform: translateX(-12px); }
    to   { opacity: 1; transform: translateX(0); }
}
@keyframes uncp-pulse-subtle {
    0%, 100% { opacity: 1; }
    50%      { opacity: 0.6; }
}
.uncp-page-enter  { animation: uncp-fade-in-up 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
.un
[repeated content omitted]`;
console.log('Content length:', css.length);
fs.writeFileSync('D:/laragon/www/uncok/resources/css/dashboard.css', css, 'utf8');
console.log('Done!');
