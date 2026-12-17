
<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { router, usePage, Head } from '@inertiajs/vue3'
import navSito from '@/Components/Nav.vue'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
    pedidos: { type: Array, default: () => [] },
    mesas: { type: Array, default: () => [] }
})

const page = usePage()

const filtroEstado = ref('todos')
const toast = ref(null)
const ahora = ref(Date.now())

let intervaloTiempo = null
let timeoutToast = null

const pedidosFiltrados = computed(() => {
    if (filtroEstado.value === 'todos') return props.pedidos

    return props.pedidos.filter(
        p => p.estado === filtroEstado.value
    )
})

const tiempoTranscurrido = (fecha) => {
    if (!fecha) return 'Sin registro'

    const timestamp = new Date(fecha).getTime()

    if (isNaN(timestamp)) return 'Sin registro'

    const diferencia = Math.max(0, ahora.value - timestamp)

    const minutos = Math.floor(diferencia / 60000)
    const horas = Math.floor(minutos / 60)
    const dias = Math.floor(horas / 24)

    if (minutos < 1) return 'Hace unos segundos'

    if (minutos < 60) {
        return `Hace ${minutos} min`
    }

    if (horas < 24) {
        return `Hace ${horas} h ${minutos % 60} min`
    }

    return `Hace ${dias} días`
}

const mostrarToast = (type, message) => {
    toast.value = { type, message }

    clearTimeout(timeoutToast)

    timeoutToast = setTimeout(() => {
        toast.value = null
    }, 3000)
}

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.error) {
            mostrarToast('error', flash.error)
        }

        if (flash?.success) {
            mostrarToast('success', flash.success)
        }
    },
    { immediate: true, deep: true }
)

const cambiarEstado = (pedido, estado) => {
    router.post(`/dashboard/preparacion/${pedido.id}/estado`, { estado }, {
        preserveScroll: true,

        onSuccess: () => {
            router.reload({
                only: ['pedidos'],
                preserveScroll: true
            })
        },

        onError: (errors) => {
            const mensajeError =
                errors.message ||
                errors.error ||
                'Ocurrió un error con el stock'

            mostrarToast('error', mensajeError)
        }
    })
}

onMounted(() => {
    intervaloTiempo = setInterval(() => {
        ahora.value = Date.now()
    }, 10000)
})

onUnmounted(() => {
    clearInterval(intervaloTiempo)
    clearTimeout(timeoutToast)
})
</script>

<template>
    <Head title="Preparación - SteamCupCafetería" />

    <div
        v-if="toast"
        class="toast-fixed"
        :class="toast.type === 'error' ? 'bg-red-600' : 'bg-green-600'"
    >
        {{ toast.message }}
    </div>

    <navSito />

    <main class="flex min-h-screen bg-zinc-100/90">
        <AppLayout />

        <section class="flex-1 min-w-0">

            <div class="mb-5 flex flex-col md:flex-row md:items-center md:justify-between gap-3 bg-zinc-950/90 px-4 py-2">

                <div class="relative flex items-center gap-4 overflow-x-auto whitespace-nowrap pb-2 border-b border-zinc-800">

                    <button
                        v-for="estado in ['todos', 'pendiente', 'en_preparacion', 'listo', 'entregado']"
                        :key="estado"
                        @click="filtroEstado = estado"
                        class="relative px-3 py-2 text-[11px] font-bold capitalize transition text-zinc-400 hover:text-white"
                        :class="{ 'text-white': filtroEstado === estado }"
                    >
                        {{ estado.replace('_', ' ') }}

                        <span
                            v-if="filtroEstado === estado"
                            class="absolute left-0 -bottom-[1px] w-full h-[2px] rounded-full"
                            :class="{
                                'bg-orange-500': estado === 'pendiente',
                                'bg-sky-500': estado === 'en_preparacion',
                                'bg-emerald-500': estado === 'listo',
                                'bg-green-600': estado === 'entregado',
                                'bg-white': estado === 'todos'
                            }"
                        ></span>
                    </button>

                </div>

            </div>

            <div
                v-if="pedidosFiltrados.length === 0"
                class="bg-white border border-zinc-200 rounded-xl p-8 text-center text-sm text-zinc-400 max-w-md mx-auto mt-12 shadow-sm"
            >
                <i class="fa-solid fa-inbox block text-zinc-300 text-3xl mb-3"></i>
                No hay pedidos en esta sección.
            </div>

            <div
                v-else
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 px-4 sm:px-6 py-2"
            >

                <div
                    v-for="pedido in pedidosFiltrados"
                    :key="pedido.id"
                    class="relative overflow-hidden bg-white rounded-3xl border border-zinc-200 p-4 flex flex-col justify-between hover:shadow-xl transition"
                >

                    <div
                        :class="{
                            'bg-orange-400': pedido.estado === 'pendiente',
                            'bg-sky-500': pedido.estado === 'en_preparacion',
                            'bg-emerald-500': pedido.estado === 'listo',
                            'bg-green-800': pedido.estado === 'entregado'
                        }"
                        class="absolute top-0 left-0 w-full h-7 rounded-t-3xl flex items-center px-4"
                    >
                        <p class="text-[10px] font-black uppercase text-white">
                            {{ pedido.estado.replace('_', ' ') }}
                        </p>
                    </div>

                    <div class="p-2">

                        <p class="text-[11px] font-bold text-zinc-500 pt-5">
                            Pedido #{{ pedido.id }}
                        </p>

                        <h2 class="text-2xl font-black text-zinc-950">
                            Mesa {{ pedido.mesa?.numero ?? '--' }}
                        </h2>

                        <div class="flex items-center justify-between mt-3 gap-2">

                            <div class="flex items-center gap-2 text-xs text-zinc-400">
                                <i class="fa-regular fa-clock"></i>

                                {{ new Date(pedido.created_at).toLocaleTimeString('es-CL', {
                                    hour: '2-digit',
                                    minute: '2-digit'
                                }) }} hrs
                            </div>

                            <span
                                class="text-xs font-black px-3 py-1 rounded-full"
                                :class="{
                                    'bg-orange-100 text-orange-700': pedido.estado === 'pendiente',
                                    'bg-sky-100 text-sky-700': pedido.estado === 'en_preparacion',
                                    'bg-emerald-100 text-emerald-700': pedido.estado === 'listo',
                                    'bg-green-100 text-green-800': pedido.estado === 'entregado'
                                }"
                            >
                                {{ tiempoTranscurrido(pedido.created_at) }}
                            </span>

                        </div>

                    </div>

                    <div class="flex justify-between px-2 mt-2">
                        <p class="text-[10px] text-zinc-400 font-black uppercase">
                            Cliente
                        </p>

                        <p class="text-sm font-black text-zinc-900">
                            {{ pedido.nombre_cliente || 'Sin nombre' }}
                        </p>
                    </div>

                    <div class="mt-3 space-y-1 px-2">

                        <p class="text-[10px] text-zinc-400 font-black uppercase mb-1">
                            Productos
                        </p>

                        <div
                            v-for="detalle in (pedido.detalles || []).slice(0, 3)"
                            :key="detalle.id"
                        >
                            <p class="text-sm font-black text-zinc-800">
                                {{ detalle.producto?.nombre || 'Producto' }}
                            </p>
                        </div>

                        <p
                            v-if="(pedido.detalles || []).length > 3"
                            class="text-xs text-zinc-400"
                        >
                            +{{ pedido.detalles.length - 3 }} más
                        </p>

                    </div>

                    <div class="mt-4 px-2">

                        <button
                            v-if="pedido.estado === 'pendiente'"
                            @click="cambiarEstado(pedido, 'en_preparacion')"
                            class="w-full bg-orange-500 text-white font-black py-3 rounded-xl hover:opacity-90 transition"
                        >
                            Iniciar preparación
                        </button>

                        <button
                            v-if="pedido.estado === 'en_preparacion'"
                            @click="cambiarEstado(pedido, 'listo')"
                            class="w-full bg-sky-500 text-white font-black py-3 rounded-xl hover:opacity-90 transition"
                        >
                            Marcar listo
                        </button>

                        <button
                            v-if="pedido.estado === 'listo'"
                            @click="cambiarEstado(pedido, 'entregado')"
                            class="w-full bg-green-700 text-white font-black py-3 rounded-xl hover:opacity-90 transition"
                        >
                            Marcar entregado
                        </button>

                        <div
                            v-if="pedido.estado === 'entregado'"
                            class="w-full bg-green-900 text-white text-center font-black py-3 rounded-xl"
                        >
                            <i class="fa-solid fa-check mr-1"></i>
                            Entregado
                        </div>

                    </div>

                </div>

            </div>

        </section>
    </main>
</template>

<style scoped>
.toast-fixed {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 9999;
    padding: 1rem 1.5rem;
    border-radius: 12px;
    color: white;
    font-weight: 800;
    font-size: 14px;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.3);
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }

    to {
        transform: translateX(0);
        opacity: 1;
    }
}
</style>
