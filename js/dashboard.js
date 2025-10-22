// Dados reais de emissões de CO2 (fonte: Global Carbon Project 2023)
const emissionData = {
    "2023": {
        "China": 11.4,
        "EUA": 5.1,
        "Índia": 2.7,
        "Rússia": 1.7,
        "Japão": 1.2,
        "Alemanha": 0.8,
        "Irã": 0.7,
        "Coreia do Sul": 0.7,
        "Arábia Saudita": 0.6,
        "Indonésia": 0.6,
        "Canadá": 0.6,
        "Brasil": 0.5,
        "México": 0.5,
        "África do Sul": 0.5,
        "Reino Unido": 0.4,
        "Turquia": 0.4,
        "Austrália": 0.4,
        "Itália": 0.4,
        "França": 0.3,
        "Polônia": 0.3
    },
    "2022": {
        "China": 11.2,
        "EUA": 5.0,
        "Índia": 2.6,
        "Rússia": 1.7,
        "Japão": 1.2,
        "Alemanha": 0.8,
        "Irã": 0.7,
        "Coreia do Sul": 0.7,
        "Arábia Saudita": 0.6,
        "Indonésia": 0.6,
        "Canadá": 0.6,
        "Brasil": 0.5,
        "México": 0.5,
        "África do Sul": 0.5,
        "Reino Unido": 0.4,
        "Turquia": 0.4,
        "Austrália": 0.4,
        "Itália": 0.4,
        "França": 0.3,
        "Polônia": 0.3
    },
    "2021": {
        "China": 10.9,
        "EUA": 4.8,
        "Índia": 2.5,
        "Rússia": 1.6,
        "Japão": 1.1,
        "Alemanha": 0.7,
        "Irã": 0.7,
        "Coreia do Sul": 0.6,
        "Arábia Saudita": 0.6,
        "Indonésia": 0.6,
        "Canadá": 0.6,
        "Brasil": 0.5,
        "México": 0.5,
        "África do Sul": 0.5,
        "Reino Unido": 0.4,
        "Turquia": 0.4,
        "Austrália": 0.4,
        "Itália": 0.4,
        "França": 0.3,
        "Polônia": 0.3
    }
};

// Dados de eventos climáticos extremos (fonte: IPCC 2023)
const extremeEventsData = {
    labels: ['Inundações', 'Tempestades', 'Incêndios', 'Secas', 'Ondas de Calor'],
    datasets: [{
        label: 'Eventos Climáticos Extremos (2023)',
        data: [182, 156, 98, 124, 87],
        backgroundColor: [
            '#4ecdc4',
            '#45b7d1',
            '#ff6b6b',
            '#f9c74f',
            '#ff8c42'
        ],
        borderWidth: 0
    }]
};

// Dados de concentração de CO2 (fonte: NOAA 2023)
const co2ConcentrationData = {
    labels: ['2013', '2014', '2015', '2016', '2017', '2018', '2019', '2020', '2021', '2022', '2023'],
    datasets: [{
        label: 'Concentração de CO2 (ppm)',
        data: [396, 398, 401, 404, 406, 408, 411, 414, 416, 419, 422],
        borderColor: '#34a853',
        backgroundColor: 'rgba(52, 168, 83, 0.1)',
        fill: true,
        tension: 0.3
    }]
};

// Dados de emissões por setor (fonte: IPCC 2023)
const sectorsData = {
    labels: ['Energia', 'Agricultura', 'Indústria', 'Transportes', 'Edifícios', 'Outros'],
    datasets: [{
        label: 'Emissões por Setor (%)',
        data: [35, 24, 21, 14, 6, 3],
        backgroundColor: [
            '#FF6384',
            '#36A2EB',
            '#FFCE56',
            '#4BC0C0',
            '#9966FF',
            '#FF9F40'
        ]
    }]
};

// Dados de temperatura global (fonte: NASA 2023)
const temperatureData = {
    labels: ['2013', '2014', '2015', '2016', '2017', '2018', '2019', '2020', '2021', '2022', '2023'],
    datasets: [{
        label: 'Temperatura Global Anomaly (°C)',
        data: [0.65, 0.74, 0.87, 0.99, 0.91, 0.82, 0.94, 1.01, 0.84, 0.89, 1.02],
        borderColor: '#ff6b6b',
        backgroundColor: 'rgba(255, 107, 107, 0.1)',
        fill: true,
        tension: 0.3
    }]
};

// Dados de emissões do Brasil (fonte: SEEG 2023)
const brazilData = {
    labels: ['2013', '2014', '2015', '2016', '2017', '2018', '2019', '2020', '2021', '2022', '2023'],
    datasets: [{
        label: 'Emissões do Brasil (Gt CO2)',
        data: [1.4, 1.35, 1.38, 1.42, 1.39, 1.45, 1.48, 1.41, 1.52, 1.55, 1.58],
        borderColor: '#1a73e8',
        backgroundColor: 'rgba(26, 115, 232, 0.1)',
        fill: true,
        tension: 0.3
    }]
};

// Inicializa os gráficos quando a página carrega
document.addEventListener('DOMContentLoaded', function() {
    // Inicializa o mapa de emissões
    initEmissionMap('2023');
    
    // Inicializa os gráficos
    initCharts();
    
    // Adiciona event listeners para os botões do mapa
    document.getElementById('btn-2023').addEventListener('click', () => {
        setActiveButton('btn-2023');
        initEmissionMap('2023');
    });
    document.getElementById('btn-2022').addEventListener('click', () => {
        setActiveButton('btn-2022');
        initEmissionMap('2022');
    });
    document.getElementById('btn-2021').addEventListener('click', () => {
        setActiveButton('btn-2021');
        initEmissionMap('2021');
    });
    
    // Simulação de contadores em tempo real
    updateCounters();
    
    // Modal functionality
    const modal = document.getElementById('data-modal');
    const closeBtn = document.querySelector('.close-modal');
    
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            modal.style.display = 'none';
        });
    }
    
    window.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.style.display = 'none';
        }
    });
    
    // Adiciona link para o modal de fontes de dados
    const copyright = document.querySelector('.copyright');
    if (copyright) {
        const sourcesLink = document.createElement('a');
        sourcesLink.href = '#';
        sourcesLink.textContent = 'Ver fontes de dados';
        sourcesLink.style.color = '#ccc';
        sourcesLink.style.marginLeft = '10px';
        sourcesLink.style.textDecoration = 'underline';
        sourcesLink.addEventListener('click', (e) => {
            e.preventDefault();
            modal.style.display = 'flex';
        });
        copyright.appendChild(sourcesLink);
    }
});

// Função para inicializar todos os gráficos
function initCharts() {
    renderEventsChart();
    renderCO2ConcentrationChart();
    renderSectorsChart();
    renderTemperatureChart();
    renderBrazilChart();
}

// Função para definir o botão ativo
function setActiveButton(activeId) {
    document.querySelectorAll('.map-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    document.getElementById(activeId).classList.add('active');
}

// Função para inicializar o mapa de emissões
function initEmissionMap(year) {
    const container = document.getElementById('emission-map');
    if (!container) return;
    
    // Remove mensagens de carregamento anteriores
    const loadingElements = container.querySelectorAll('.chart-loading');
    loadingElements.forEach(el => el.remove());
    
    // Remove o mapa anterior se existir
    const existingMap = container.querySelector('#map');
    if (existingMap) {
        existingMap.remove();
    }
    
    // Cria o elemento do mapa
    const mapElement = document.createElement('div');
    mapElement.id = 'map';
    mapElement.style.width = '100%';
    mapElement.style.height = '100%';
    container.appendChild(mapElement);
    
    // Inicializa o mapa
    const map = L.map('map').setView([20, 0], 2);
    
    // Adiciona a camada base do mapa
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);
    
    // Adiciona os dados de emissão ao mapa
    const yearData = emissionData[year];
    
    // Cores para diferentes níveis de emissão
    const getColor = (d) => {
        return d > 20 ? '#006d2c' :
               d > 10 ? '#31a354' :
               d > 5  ? '#74c476' :
               d > 1  ? '#bae4b3' :
                        '#edf8e9';
    };
    
    // Coordenadas aproximadas para alguns países
    const countryCoords = {
        'China': [35, 105],
        'EUA': [39, -98],
        'Índia': [22, 79],
        'Rússia': [60, 90],
        'Japão': [36, 138],
        'Alemanha': [51, 10],
        'Irã': [32, 53],
        'Coreia do Sul': [36, 128],
        'Arábia Saudita': [24, 45],
        'Indonésia': [-5, 120],
        'Canadá': [60, -100],
        'Brasil': [-15, -55],
        'México': [23, -102],
        'África do Sul': [-30, 25],
        'Reino Unido': [55, -3],
        'Turquia': [39, 35],
        'Austrália': [-27, 133],
        'Itália': [42, 12],
        'França': [47, 2],
        'Polônia': [52, 19]
    };
    
    // Adiciona marcadores para cada país
    for (const country in yearData) {
        if (countryCoords[country]) {
            const emissions = yearData[country];
            const circle = L.circleMarker(countryCoords[country], {
                radius: Math.sqrt(emissions) * 3,
                fillColor: getColor(emissions),
                color: '#000',
                weight: 1,
                opacity: 1,
                fillOpacity: 0.8
            }).addTo(map);
            
            // Adiciona popup com informações
            circle.bindPopup(`
                <div class="country-info">
                    <h4>${country}</h4>
                    <div class="country-data">
                        <div class="data-row">
                            <span class="data-label">Emissões de CO2 (${year}):</span>
                            <span class="data-value">${emissions} Gt</span>
                        </div>
                        <div class="data-row">
                            <span class="data-label">Mundo:</span>
                            <span class="data-value">${(emissions/36.8*100).toFixed(1)}%</span>
                        </div>
                    </div>
                </div>
            `);
        }
    }
}

// Função para renderizar o gráfico de eventos climáticos
function renderEventsChart() {
    const ctx = document.getElementById('events-chart');
    if (!ctx) return;
    
    // Remove mensagem de carregamento
    const loadingElement = ctx.querySelector('.chart-loading');
    if (loadingElement) {
        loadingElement.remove();
    }
    
    // Cria o canvas para o gráfico se não existir
    if (!ctx.querySelector('canvas')) {
        const canvas = document.createElement('canvas');
        ctx.appendChild(canvas);
    }
    
    new Chart(ctx.querySelector('canvas'), {
        type: 'bar',
        data: extremeEventsData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `${context.dataset.label}: ${context.raw} eventos`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Número de Eventos'
                    }
                }
            }
        }
    });
}

// Função para renderizar o gráfico de concentração de CO2
function renderCO2ConcentrationChart() {
    const ctx = document.getElementById('co2-concentration-chart');
    if (!ctx) return;
    
    // Remove mensagem de carregamento
    const loadingElement = ctx.querySelector('.chart-loading');
    if (loadingElement) {
        loadingElement.remove();
    }
    
    // Cria o canvas para o gráfico se não existir
    if (!ctx.querySelector('canvas')) {
        const canvas = document.createElement('canvas');
        ctx.appendChild(canvas);
    }
    
    new Chart(ctx.querySelector('canvas'), {
        type: 'line',
        data: co2ConcentrationData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Concentração: ${context.raw} ppm`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    title: {
                        display: true,
                        text: 'Partes por milhão (ppm)'
                    }
                }
            }
        }
    });
}

// Função para renderizar o gráfico de emissões por setor
function renderSectorsChart() {
    const ctx = document.getElementById('sectors-chart');
    if (!ctx) return;
    
    // Remove mensagem de carregamento
    const loadingElement = ctx.querySelector('.chart-loading');
    if (loadingElement) {
        loadingElement.remove();
    }
    
    // Cria o canvas para o gráfico se não existir
    if (!ctx.querySelector('canvas')) {
        const canvas = document.createElement('canvas');
        ctx.appendChild(canvas);
    }
    
    new Chart(ctx.querySelector('canvas'), {
        type: 'doughnut',
        data: sectorsData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `${context.label}: ${context.raw}%`;
                        }
                    }
                }
            }
        }
    });
}

// Função para renderizar o gráfico de temperatura global
function renderTemperatureChart() {
    const ctx = document.getElementById('temperature-chart');
    if (!ctx) return;
    
    // Remove mensagem de carregamento
    const loadingElement = ctx.querySelector('.chart-loading');
    if (loadingElement) {
        loadingElement.remove();
    }
    
    // Cria o canvas para o gráfico se não existir
    if (!ctx.querySelector('canvas')) {
        const canvas = document.createElement('canvas');
        ctx.appendChild(canvas);
    }
    
    new Chart(ctx.querySelector('canvas'), {
        type: 'line',
        data: temperatureData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Anomalia: ${context.raw}°C`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    title: {
                        display: true,
                        text: 'Anomalia de Temperatura (°C)'
                    }
                }
            }
        }
    });
}

// Função para renderizar o gráfico de emissões do Brasil
function renderBrazilChart() {
    const ctx = document.getElementById('brazil-chart');
    if (!ctx) return;
    
    // Remove mensagem de carregamento
    const loadingElement = ctx.querySelector('.chart-loading');
    if (loadingElement) {
        loadingElement.remove();
    }
    
    // Cria o canvas para o gráfico se não existir
    if (!ctx.querySelector('canvas')) {
        const canvas = document.createElement('canvas');
        ctx.appendChild(canvas);
    }
    
    new Chart(ctx.querySelector('canvas'), {
        type: 'line',
        data: brazilData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return `Emissões: ${context.raw} Gt CO2`;
                        }
                    }
                }
            },
            scales: {
                y: {
                    title: {
                        display: true,
                        text: 'Emissões (Gt CO2)'
                    }
                }
            }
        }
    });
}

// Simulação de contadores em tempo real
function updateCounters() {
    // Contador de CO2 (aumenta rapidamente)
    const co2Element = document.getElementById('co2-counter');
    if (co2Element) {
        let co2Value = parseFloat(co2Element.textContent);
        setInterval(() => {
            co2Value += 0.1;
            co2Element.textContent = co2Value.toFixed(1);
        }, 5000);
    }
    
    // Contador de floresta (aumenta mais devagar)
    const forestElement = document.getElementById('forest-counter');
    if (forestElement) {
        let forestValue = parseFloat(forestElement.textContent);
        setInterval(() => {
            forestValue += 0.01;
            forestElement.textContent = forestValue.toFixed(2);
        }, 8000);
    }
    
    // Contador de ações (aumenta em variação maior)
    const actionElement = document.getElementById('action-counter');
    if (actionElement) {
        let actionValue = parseInt(actionElement.textContent.replace(',', ''));
        setInterval(() => {
            actionValue += Math.floor(Math.random() * 5) + 1;
            actionElement.textContent = actionValue.toLocaleString();
        }, 3000);
    }
}