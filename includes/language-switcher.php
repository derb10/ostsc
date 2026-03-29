<div class="lang-switcher">
    <div class="dropdown">
        <button class="dropdown-toggle" type="button" id="langDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <span class="lang-icon">🌐</span>
            <span class="lang-current"><?php 
                $langs = ['en' => 'English', 'am' => 'አማርኛ', 'om' => 'Afaan Oromoo'];
                echo $langs[Lang::get()] ?? 'English';
            ?></span>
            <i class="fas fa-chevron-down"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="langDropdown">
            <a class="dropdown-item <?= Lang::get() === 'en' ? 'active' : '' ?>" href="?lang=en">
                <span class="flag">🇬🇧</span> English
            </a>
            <a class="dropdown-item <?= Lang::get() === 'am' ? 'active' : '' ?>" href="?lang=am">
                <span class="flag">🇪🇹</span> አማርኛ
            </a>
            <a class="dropdown-item <?= Lang::get() === 'om' ? 'active' : '' ?>" href="?lang=om">
                <span class="flag">🟢</span> Afaan Oromoo
            </a>
        </div>
    </div>
</div>

<style>
.lang-switcher {
    position: relative;
    display: inline-block;
}
.lang-switcher .dropdown-toggle {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 6px;
    color: white;
    cursor: pointer;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}
.lang-switcher .dropdown-toggle:hover {
    background: rgba(255,255,255,0.2);
}
.lang-switcher .dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 5px;
    background: white;
    border-radius: 8px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    min-width: 180px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
    z-index: 1000;
}
.lang-switcher:hover .dropdown-menu {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}
.lang-switcher .dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    color: #333;
    text-decoration: none;
    transition: background 0.2s;
}
.lang-switcher .dropdown-item:hover {
    background: #f5f5f5;
}
.lang-switcher .dropdown-item.active {
    background: var(--oromo-red);
    color: white;
}
.lang-switcher .dropdown-item .flag {
    font-size: 1.2rem;
}
.lang-icon {
    font-size: 1.1rem;
}
@media (max-width: 768px) {
    .lang-switcher .dropdown-menu {
        position: fixed;
        top: auto;
        bottom: 0;
        left: 0;
        right: 0;
        border-radius: 20px 20px 0 0;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.lang-switcher .dropdown-item').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const lang = this.getAttribute('href').split('lang=')[1];
            fetch('<?= SITE_URL ?>/api/set-language.php?lang=' + lang)
                .then(() => window.location.reload());
        });
    });
});
</script>
