document.addEventListener('DOMContentLoaded', function() {
    // Atualiza a interface com base no estado de login
    updateAuthUI();
    
    // Adiciona funcionalidade de logout
    const logoutBtn = document.getElementById('logout-btn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', function(e) {
            e.preventDefault();
            appDB.logout();
            window.location.reload();
        });
    }
});

// function updateAuthUI() {
//     const authButtons = document.querySelector('.auth-buttons');
//     if (!authButtons) return;
    
//     if (appDB.isLoggedIn()) {
//         const user = appDB.getCurrentUser();
//         authButtons.innerHTML = `
//             <span style="margin-right: 10px; color: var(--neutral-gray);">Olá, ${user.name.split(' ')[0]}</span>
//             <a href="#" class="btn btn-outline" id="logout-btn">Sair</a>
//         `;
//     } else {
//         authButtons.innerHTML = `
//             <a href="login.php" class="btn btn-outline">Entrar</a>
//             <a href="cadastro.php" class="btn btn-primary">Cadastrar</a>
//         `;
//     }
// }