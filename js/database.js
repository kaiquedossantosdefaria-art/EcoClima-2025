// Simulação de um banco de dados usando localStorage

class Database {
    constructor() {
        this.usersKey = 'climavox_users';
        this.sessionsKey = 'climavox_sessions';
        this.init();
    }

    init() {
        // Inicializa o armazenamento se não existir
        if (!localStorage.getItem(this.usersKey)) {
            localStorage.setItem(this.usersKey, JSON.stringify([]));
        }
        if (!localStorage.getItem(this.sessionsKey)) {
            localStorage.setItem(this.sessionsKey, JSON.stringify([]));
        }
    }

    // Operações de usuário
    getUsers() {
        return JSON.parse(localStorage.getItem(this.usersKey)) || [];
    }

    saveUsers(users) {
        localStorage.setItem(this.usersKey, JSON.stringify(users));
    }

    // Operações de sessão
    getSessions() {
        return JSON.parse(localStorage.getItem(this.sessionsKey)) || [];
    }

    saveSessions(sessions) {
        localStorage.setItem(this.sessionsKey, JSON.stringify(sessions));
    }

    // Métodos para usuários
    createUser(userData) {
        const users = this.getUsers();
        
        // Verifica se o email já existe
        if (users.find(user => user.email === userData.email)) {
            throw new Error('Email já cadastrado');
        }

        // Adiciona ID e data de criação
        const newUser = {
            id: Date.now().toString(),
            ...userData,
            createdAt: new Date().toISOString(),
            updatedAt: new Date().toISOString()
        };

        users.push(newUser);
        this.saveUsers(users);

        return newUser;
    }

    getUserByEmail(email) {
        const users = this.getUsers();
        return users.find(user => user.email === email);
    }

    getUserById(id) {
        const users = this.getUsers();
        return users.find(user => user.id === id);
    }

    // Métodos para sessões
    createSession(userId) {
        const sessions = this.getSessions();
        
        // Remove sessões existentes para o usuário
        const filteredSessions = sessions.filter(session => session.userId !== userId);
        
        // Cria nova sessão
        const newSession = {
            id: Date.now().toString(),
            userId: userId,
            token: this.generateToken(),
            createdAt: new Date().toISOString(),
            expiresAt: new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString() // 7 dias
        };

        filteredSessions.push(newSession);
        this.saveSessions(filteredSessions);

        return newSession;
    }

    getSessionByToken(token) {
        const sessions = this.getSessions();
        return sessions.find(session => session.token === token);
    }

    deleteSession(token) {
        const sessions = this.getSessions();
        const filteredSessions = sessions.filter(session => session.token !== token);
        this.saveSessions(filteredSessions);
    }

    // Utilitários
    generateToken() {
        return Math.random().toString(36).substring(2) + Date.now().toString(36);
    }

    // Verifica se o usuário está logado
    isLoggedIn() {
        const token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
        if (!token) return false;

        const session = this.getSessionByToken(token);
        if (!session) return false;

        // Verifica se a sessão expirou
        if (new Date(session.expiresAt) < new Date()) {
            this.deleteSession(token);
            localStorage.removeItem('auth_token');
            sessionStorage.removeItem('auth_token');
            return false;
        }

        return true;
    }

    // Obtém o usuário logado
    getCurrentUser() {
        const token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
        if (!token) return null;

        const session = this.getSessionByToken(token);
        if (!session) return null;

        // Verifica se a sessão expirou
        if (new Date(session.expiresAt) < new Date()) {
            this.deleteSession(token);
            localStorage.removeItem('auth_token');
            sessionStorage.removeItem('auth_token');
            return null;
        }

        return this.getUserById(session.userId);
    }

    // Logout
    logout() {
        const token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
        if (token) {
            this.deleteSession(token);
            localStorage.removeItem('auth_token');
            sessionStorage.removeItem('auth_token');
        }
    }
}

// Instância global do banco de dados
const appDB = new Database();