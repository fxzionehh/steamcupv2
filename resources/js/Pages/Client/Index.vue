
<script setup>
import { onUnmounted, ref, computed, watch } from 'vue'
import axios from 'axios'
import { useForm } from '@inertiajs/vue3'
import navSito from '@/Components/Nav.vue'

let intervalo = null

const props = defineProps({
    mesaActual: Object,
    productos: Array,
    pedidoActual: Object,
    puedePedir: Boolean
})

const paso = ref(1)
const productoSeleccionado = ref(null)
const pedidoActualLocal = ref(props.pedidoActual || null)
const mensajeError = ref('')

const estadoTexto = {
    pendiente: 'Pedido solicitado',
    en_preparacion: 'Preparando tu café',
    listo: 'Listo',
    entregado: 'Entregado',
}

const iniciarPolling = (id) => {
    if (intervalo) clearInterval(intervalo)

    intervalo = setInterval(async () => {
        try {
            const res = await axios.get(`/pedidos/${id}`)

            pedidoActualLocal.value = {
                ...pedidoActualLocal.value,
                estado: res.data.estado,
                detalles: res.data.detalles
            }

        } catch (err) {
            console.log('Error al consultar el pedido:', err)
        }
    }, 3000)
}

watch(
    pedidoActualLocal,
    (nuevoPedido) => {
        if (nuevoPedido?.id) {
            iniciarPolling(nuevoPedido.id)
        } else {
            if (intervalo) clearInterval(intervalo)
        }
    },
    { immediate: true }
)

onUnmounted(() => {
    if (intervalo) clearInterval(intervalo)
})

const mesaId = computed(() => props.mesaActual?.id ?? null)

const form = useForm({
    mesa_id: mesaId.value,
    nombre_cliente: '',
    producto_id: null,
    tamano: null,
})

const precioSeleccionado = computed(() => {
    if (!productoSeleccionado.value || !form.tamano) return 0

    return productoSeleccionado.value[`precio_${form.tamano}`] || 0
})

const seleccionarProducto = (p) => {
    if (!props.puedePedir || pedidoActualLocal.value || p.stock <= 0) return

    productoSeleccionado.value = p
    form.producto_id = p.id
    paso.value = 2
}

const irNombre = () => {
    if (!form.tamano) return
    paso.value = 3
}

const volver = () => {
    paso.value--
}

const confirmar = () => {
    if (!form.nombre_cliente || !form.tamano || !form.producto_id) return

    mensajeError.value = ''

    form.post('/pedidos', {
        preserveScroll: true,

        onSuccess: (page) => {
            pedidoActualLocal.value = page.props.pedidoActual

            paso.value = 1
            productoSeleccionado.value = null

            form.reset()
            form.tamano = null
            form.producto_id = null
        },

        onError: (errors) => {
            if (errors.pedido) {
                mensajeError.value = errors.pedido
            }
        }
    })
}
</script>

<template>
    <div class="min-h-screen bg-black text-white font-sans selection:bg-amber-400 selection:text-black">

        <navSito />

        <div
            v-if="!mesaActual"
            class="flex flex-col items-center justify-center min-h-[80vh] text-center px-8"
        >
            <h2 class="text-3xl font-black uppercase tracking-tighter">
                Mesa no encontrada
            </h2>
        </div>

        <div v-else class="max-w-2xl mx-auto pb-10">

            <!-- ENCABEZADO -->
            <header class="p-6 border-b border-zinc-800 flex justify-between items-center bg-black sticky top-0 z-20">
                <div>
                    <p class="text-[10px] font-bold text-zinc-500 uppercase tracking-widest">
                        Estás en
                    </p>

                    <h1 class="text-2xl font-black">
                        MESA {{ mesaActual.numero }}
                    </h1>
                </div>

                <div
                    v-if="pedidoActualLocal && puedePedir"
                    class="px-4 py-1.5 bg-amber-500 text-black rounded-full text-[10px] font-black uppercase animate-pulse"
                >
                    {{ estadoTexto[pedidoActualLocal.estado] }}
                </div>

                <div
                    v-else-if="!puedePedir"
                    class="px-4 py-1.5 bg-red-500/20 text-red-400 rounded-full text-[10px] font-black uppercase"
                >
                    Mesa ocupada
                </div>
            </header>

            <!-- LISTADO DE PRODUCTOS -->
            <div
                v-if="paso === 1"
                class="p-6 animate-in slide-in-from-bottom-10"
            >

                <h2 class="text-2xl font-black uppercase italic text-zinc-500 mb-6">
                    Nuestra carta
                </h2>

                <!-- AVISO DE MESA OCUPADA -->
                <div
                    v-if="!puedePedir"
                    class="mb-6 p-5 rounded-2xl bg-amber-500/10 border border-amber-500/30"
                >
                    <h3 class="font-black text-amber-400 uppercase">
                        Mesa ocupada
                    </h3>

                    <p class="text-sm text-zinc-300 mt-2">
                        Puedes visualizar nuestros productos, pero no realizar pedidos porque esta mesa ya está ocupada.
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4">

                    <button
                        v-for="p in productos"
                        :key="p.id"
                        @click="seleccionarProducto(p)"
                        :disabled="!puedePedir || pedidoActualLocal !== null || p.stock <= 0"
                        :class="[
                            !puedePedir || pedidoActualLocal !== null || p.stock <= 0
                                ? 'opacity-40 cursor-not-allowed'
                                : 'hover:border-amber-500',
                            p.stock > 0
                                ? 'bg-zinc-900 border-zinc-800'
                                : 'bg-zinc-900/50 border-zinc-900 opacity-50'
                        ]"
                        class="p-4 rounded-3xl border transition-all active:scale-95 text-left"
                    >

                        <h3 class="font-black uppercase">
                            {{ p.nombre }}
                        </h3>

                        <p class="text-amber-400 font-bold mt-2">
                            ${{ Number(p.precio_normal).toLocaleString('es-CL') }}
                        </p>

                        <p
                            v-if="p.stock <= 0"
                            class="text-xs text-red-400 mt-2 font-bold uppercase"
                        >
                            Sin stock
                        </p>

                    </button>

                </div>
            </div>

            <!-- SELECCIONAR TAMAÑO -->
            <div
                v-else-if="paso === 2"
                class="p-6 animate-in slide-in-from-right-10"
            >

                <button
                    @click="volver"
                    class="mb-8 text-zinc-500 font-bold hover:text-white flex items-center gap-2"
                >
                    ← VOLVER
                </button>

                <div class="mb-8 bg-zinc-900 p-6 rounded-3xl flex items-center gap-4">
                    <h2 class="text-3xl font-black uppercase italic">
                        {{ productoSeleccionado.nombre }}
                    </h2>
                </div>

                <div class="grid grid-cols-2 gap-3">

                    <button
                        v-for="t in ['nano', 'mini', 'normal', 'max']"
                        :key="t"
                        @click="form.tamano = t"
                        :class="form.tamano === t
                            ? 'bg-amber-500 text-black'
                            : 'bg-zinc-900 text-white'"
                        class="rounded-3xl border-2 p-4 font-black uppercase"
                    >
                        {{ t }}

                        <div class="text-xs mt-1 opacity-70">
                            ${{ Number(productoSeleccionado[`precio_${t}`]).toLocaleString('es-CL') }}
                        </div>
                    </button>

                </div>

                <div class="mt-8 p-6 bg-zinc-900 rounded-3xl flex justify-between">
                    <span>Total</span>

                    <span class="text-2xl font-black">
                        ${{ Number(precioSeleccionado).toLocaleString('es-CL') }}
                    </span>
                </div>

                <button
                    @click="irNombre"
                    :disabled="!form.tamano"
                    class="w-full mt-6 bg-white text-black py-6 rounded-2xl font-black uppercase disabled:opacity-50"
                >
                    Continuar
                </button>

            </div>

            <!-- NOMBRE DEL CLIENTE -->
            <div
                v-else
                class="p-6 animate-in slide-in-from-right-10"
            >

                <button
                    @click="volver"
                    class="mb-8 text-zinc-500 font-bold"
                >
                    ← VOLVER
                </button>

                <h2 class="text-4xl font-black mb-8 uppercase italic">
                    ¿Quién pide?
                </h2>

                <div class="bg-zinc-900 p-8 rounded-3xl">

                    <input
                        v-model="form.nombre_cliente"
                        class="w-full bg-black border-2 border-zinc-800 rounded-2xl p-6 text-xl font-bold"
                        placeholder="Escribe tu nombre..."
                    />

                    <p
                        v-if="mensajeError"
                        class="text-red-400 text-sm mt-4 font-bold"
                    >
                        {{ mensajeError }}
                    </p>

                    <button
                        @click="confirmar"
                        :disabled="form.processing || !form.nombre_cliente.trim()"
                        class="w-full mt-6 bg-amber-500 text-black py-6 rounded-2xl font-black uppercase disabled:opacity-50"
                    >
                        {{ form.processing ? 'ENVIANDO...' : 'Pedir' }}
                    </button>

                </div>
            </div>

            <!-- RESUMEN DEL PEDIDO -->
            <div
                v-if="pedidoActualLocal && puedePedir"
                class="p-6"
            >

                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">

                    <h2 class="text-xl font-black uppercase mb-4">
                        Resumen del pedido
                    </h2>

                    <p class="text-zinc-400 text-sm uppercase">
                        Cliente
                    </p>

                    <p class="text-lg font-bold mb-4">
                        {{ pedidoActualLocal.nombre_cliente }}
                    </p>

                    <p class="text-zinc-400 text-sm uppercase mb-2">
                        Productos
                    </p>

                    <div
                        v-for="detalle in pedidoActualLocal.detalles"
                        :key="detalle.id"
                        class="py-3 border-b border-zinc-800 last:border-none"
                    >
                        <div class="flex justify-between">

                            <div>
                                <p class="font-bold uppercase">
                                    {{ detalle.producto?.nombre }}
                                </p>

                                <p class="text-xs text-zinc-400 uppercase">
                                    Tamaño: {{ detalle.tamano }} · Cant: {{ detalle.cantidad }}
                                </p>
                            </div>

                            <p class="font-black text-amber-400">
                                ${{ Number(detalle.subtotal).toLocaleString('es-CL') }}
                            </p>

                        </div>
                    </div>

                    <div class="mt-4 p-3 rounded-xl bg-amber-500/10 border border-amber-500/30">
                        <p class="text-amber-400 font-bold uppercase text-sm">
                            {{ estadoTexto[pedidoActualLocal.estado] }}
                        </p>
                    </div>

                </div>
            </div>

        </div>
    </div>
</template>

<style scoped>
.scrollbar-hide::-webkit-scrollbar {
    display: none;
}

.scrollbar-hide {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
