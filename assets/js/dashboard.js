jQuery(document).ready(function($) {
    console.log("Dashboard JS carregado");

    $.post(ajax_obj.ajax_url, { action: 'get_dashboard_data' }, function(response) {
        console.log("Resposta AJAX:", response);

        if(response.success){
            $("#dash-ideacao").text(response.data.ideacao);
            $("#dash-mvp").text(response.data.mvp);
            $("#dash-operacao").text(response.data.operacao);
            $("#dash-escala").text(response.data.escala);
            $("#dash-total").text(response.data.total);
        }
    }).fail(function(err){
        console.error("Erro ao carregar dados do dashboard", err);
    });
});

document.addEventListener('DOMContentLoaded', () => {
    function atualizarDashboard() {
        fetch(dashboard_ajax.ajax_url + '?action=get_dashboard_data')
            .then(res => res.json())
            .then(data => {
                document.getElementById('dash-ideacao').textContent = data.ideacao;
                document.getElementById('dash-mvp').textContent = data.mvp;
                document.getElementById('dash-operacao').textContent = data.operacao;
                document.getElementById('dash-escala').textContent = data.escala;
                document.getElementById('dash-total').textContent = data.total;
            });
    }

    atualizarDashboard(); // carrega ao abrir a página
    setInterval(atualizarDashboard, 30000); // atualiza a cada 30s
});
