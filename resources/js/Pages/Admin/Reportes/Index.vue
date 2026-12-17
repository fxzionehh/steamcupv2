
<script setup>
import { computed, ref } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import { Line, Bar, Pie } from 'vue-chartjs'
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    ArcElement,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    Filler
} from 'chart.js'

import navSito from '@/Components/Nav.vue'
import AppLayout from '@/Layouts/AppLayout.vue'

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    ArcElement,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
    Filler
)

const props = defineProps({
    totalPedidos: Number,
    pedidosPagados: Number,
    ingresos: Number,
    ticketPromedio: Number,
    porEstado: Array,
    porDia: Array,
    ingresosPorDia: Array,
    topProductos: Array,
    desde: String,
    hasta: String
})

const formatoDinero = (valor) => {
    return new Intl.NumberFormat('es-CL', {
        style: 'currency',
        currency: 'CLP',
        maximumFractionDigits: 0
    }).format(Number(valor || 0))
}

const formatoFecha = (fecha) => {
    const [year, month, day] = fecha.split('-')
    return `${day}/${month}`
}

const actualizarFechas = (event, campo) => {
    const valor = event.target.value

    const fechas = {
        desde: props.desde,
        hasta: props.hasta
    }

    fechas[campo] = valor

    if (fechas.desde && fechas.hasta && fechas.desde > fechas.hasta) {
        return
    }

    router.get(
        route('admin.reportes.index'),
        fechas,
        {
            preserveState: true,
            preserveScroll: true,
            replace: true
        }
    )
}

const estadosChart = computed(() => ({
    labels: props.porEstado.map(item => item.estado),
    datasets: [{
        data: props.porEstado.map(item => Number(item.total)),
        backgroundColor: [
            '#16a34a',
            '#f59e0b',
            '#3b82f6',
            '#ef4444',
            '#8b5cf6',
            '#14b8a6',
            '#64748b'
        ],
        borderWidth: 0,
        hoverOffset: 8
    }]
}))

const pedidosChart = computed(() => ({
    labels: props.porDia.map(item => formatoFecha(item.fecha)),
    datasets: [{
        label: 'Pedidos',
        data: props.porDia.map(item => Number(item.total)),
        borderColor: '#3b82f6',
        backgroundColor: 'rgba(59, 130, 246, 0.10)',
        fill: true,
        tension: 0.4,
        pointRadius: 4,
        pointHoverRadius: 6
    }]
}))

const ingresosChart = computed(() => ({
    labels: props.ingresosPorDia.map(item => formatoFecha(item.fecha)),
    datasets: [{
        label: 'Ingresos',
        data: props.ingresosPorDia.map(item => Number(item.total)),
        borderColor: '#16a34a',
        backgroundColor: 'rgba(22, 163, 74, 0.10)',
        fill: true,
        tension: 0.4,
        pointRadius: 4
    }]
}))

const productosChart = computed(() => ({
    labels: props.topProductos.map(item => item.nombre),
    datasets: [{
        label: 'Unidades vendidas',
        data: props.topProductos.map(item => Number(item.total)),
        backgroundColor: '#3b82f6',
        borderRadius: 7,
        maxBarThickness: 35
    }]
}))

const opcionesLinea = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false
        }
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                precision: 0
            },
            grid: {
                color: '#f4f4f5'
            }
        },
        x: {
            grid: {
                display: false
            }
        }
    }
}

const opcionesIngresos = {
    ...opcionesLinea,
    scales: {
        ...opcionesLinea.scales,
        y: {
            beginAtZero: true,
            ticks: {
                callback: value => formatoDinero(value)
            },
            grid: {
                color: '#f4f4f5'
            }
        }
    },
    plugins: {
        legend: {
            display: false
        },
        tooltip: {
            callbacks: {
                label: context => formatoDinero(context.raw)
            }
        }
    }
}

const opcionesBarras = {
    responsive: true,
    maintainAspectRatio: false,
    indexAxis: 'y',
    plugins: {
        legend: {
            display: false
        }
    },
    scales: {
        x: {
            beginAtZero: true,
            ticks: {
                precision: 0
            },
            grid: {
                color: '#f4f4f5'
            }
        },
        y: {
            grid: {
                display: false
            }
        }
    }
}

const opcionesPie = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                padding: 18
            }
        }
    }
}
</script>

<template>
    <Head title="Reportes y estadísticas - SteamCup Cafetería" />

    <navSito />

    <div class="flex min-h-screen bg-zinc-50">
        <AppLayout />

        <main class="min-w-0 flex-1 overflow-y-auto p-4 md:p-8">
            <div class="mx-auto max-w-7xl">

                <div class="mb-8 flex flex-col justify-between gap-5 md:flex-row md:items-center">
                    <div>
                      

                        <h1 class="text-3xl font-bold tracking-tight text-zinc-900">
                            Reportes y estadísticas
                        </h1>

                    </div>

         
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">

                    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm md:p-6">
                        <div class="mb-5">
                            <h2 class="font-bold text-zinc-800">
                                Pedidos por día
                            </h2>

                   
                        </div>

                        <div v-if="porDia.length" class="h-[300px]">
                            <Line :data="pedidosChart" :options="opcionesLinea" />
                        </div>

                        <div v-else class="flex h-[300px] items-center justify-center text-sm text-zinc-400">
                            No hay pedidos en este período.
                        </div>
                    </section>

                    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm md:p-6">
                        <div class="mb-5">
                            <h2 class="font-bold text-zinc-800">
                                Pedidos por estado
                            </h2>

                        </div>

                        <div v-if="porEstado.length" class="h-[300px]">
                            <Pie :data="estadosChart" :options="opcionesPie" />
                        </div>

                        <div v-else class="flex h-[300px] items-center justify-center text-sm text-zinc-400">
                            Sin información disponible.
                        </div>
                    </section>

                    <section class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm md:p-6">
                        <div class="mb-5">
                            <h2 class="font-bold text-zinc-800">
                                Productos más vendidos
                            </h2>

                     
                        </div>

                        <div v-if="topProductos.length" class="h-[300px]">
                            <Bar :data="productosChart" :options="opcionesBarras" />
                        </div>

                        <div v-else class="flex h-[300px] items-center justify-center text-sm text-zinc-400">
                            No hay productos vendidos en este período.
                        </div>
                    </section>

           

                </div>
            </div>
        </main>
    </div>
</template>