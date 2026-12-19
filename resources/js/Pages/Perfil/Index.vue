<script setup>
import { ref, watch } from 'vue'
import { useForm, usePage, Head } from '@inertiajs/vue3'
import navSito from '@/Components/Nav.vue'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps({
    perfil: {
        type: Object,
        required: true,
    },
    seccion: {
        type: String,
        default: 'datos',
    },
})

const page = usePage()
const toast = ref(null)
const showPasswords = ref(false)
const seccionActiva = ref(props.seccion || 'datos')
let timeoutToast = null

watch(
    () => props.seccion,
    (nuevaSeccion) => {
        seccionActiva.value = nuevaSeccion || 'datos'
    }
)

const mostrarToast = (type, message) => {
    toast.value = { type, message }
    clearTimeout(timeoutToast)
    timeoutToast = setTimeout(() => {
        toast.value = null
    }, 3500)
}

watch(
    () => page.props.flash,
    (flash) => {
        if (flash?.error) {
            mostrarToast('error', flash.error)
        } else if (flash?.success) {
            mostrarToast('success', flash.success)
        }
    },
    { immediate: true, deep: true }
)

const nombreForm = useForm({
    name: props.perfil.name || '',
    email: props.perfil.email || '',
})

watch(
    () => props.perfil,
    (nuevoPerfil) => {
        if (nuevoPerfil) {
            nombreForm.name = nuevoPerfil.name || ''
            nombreForm.email = nuevoPerfil.email || ''
        }
    },
    { deep: true }
)

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
})

const bloquearNumeros = (event) => {
    if (/[0-9]/.test(event.key)) {
        event.preventDefault()
    }
}

const limpiarNumerosNombre = (event) => {
    nombreForm.name = event.target.value.replace(/[0-9]/g, '')
}

const guardarNombre = () => {
    nombreForm.name = nombreForm.name.replace(/[0-9]/g, '').trim()

    if (!nombreForm.name) {
        nombreForm.setError('name', 'El nombre es obligatorio y no debe contener números.')
        return
    }

    nombreForm.post('/dashboard/perfil/nombre', {
        preserveScroll: true,
    })
}

const guardarPassword = () => {
    passwordForm.post('/dashboard/perfil/password', {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset()
        },
    })
}
</script>

<template>
    <Head title="Mi Cuenta - SteamCupCafetería" />

    <div
        v-if="toast"
        class="fixed bottom-6 right-5 z-[9999] px-5 py-3.5 text-white rounded-xl shadow-xl font-bold text-sm"
        :class="toast.type === 'error' ? 'bg-red-600' : 'bg-emerald-600'"
    >
        {{ toast.message }}
    </div>

    <navSito />

    <div class="min-h-screen bg-zinc-100/90 md:flex">
        <AppLayout />

        <main class="flex-1 p-4 md:p-8 pb-24 md:pb-8">
            <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h1 class="text-3xl font-black text-zinc-900">Mi Cuenta</h1>
                    <p class="text-sm text-zinc-500 mt-1">
                        Actualiza tu nombre o cambia tu contraseña de acceso
                    </p>
                </div>

                <span class="self-start sm:self-auto px-3 py-1 rounded-full bg-zinc-900 text-white text-xs font-bold uppercase tracking-wider">
                    {{ perfil.rol }}
                </span>
            </div>

            <div class="mb-6 flex gap-2">
                <button
                    type="button"
                    @click="seccionActiva = 'datos'"
                    class="px-4 py-2 rounded-xl text-sm font-bold transition"
                    :class="seccionActiva === 'datos' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50'"
                >
                    <i class="fa-solid fa-id-card mr-2"></i>
                    Datos personales
                </button>
                <button
                    type="button"
                    @click="seccionActiva = 'password'"
                    class="px-4 py-2 rounded-xl text-sm font-bold transition"
                    :class="seccionActiva === 'password' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50'"
                >
                    <i class="fa-solid fa-lock mr-2"></i>
                    Cambiar contraseña
                </button>
            </div>

            <div class="max-w-2xl">
                <section v-if="seccionActiva === 'datos'" class="bg-white rounded-2xl border border-zinc-200 shadow-sm overflow-hidden">
                    <div class="bg-zinc-900 text-white px-5 py-4 flex items-center gap-2">
                        <i class="fa-solid fa-id-card text-amber-400"></i>
                        <h2 class="font-bold text-sm uppercase tracking-wide">Datos personales</h2>
                    </div>

                    <form @submit.prevent="guardarNombre" class="p-6 space-y-4">
                        <div>
                            <label class="text-[10px] font-bold text-zinc-500 uppercase">Correo electrónico</label>
                            <input
                                v-model="nombreForm.email"
                                type="email"
                                placeholder="tu_correo@gmail.com"
                                class="w-full mt-1 px-3 py-2.5 text-sm border border-zinc-300 rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none"
                                :class="{ 'border-red-500': nombreForm.errors.email }"
                            />
                            <p v-if="nombreForm.errors.email" class="text-red-500 text-xs font-semibold mt-1">
                                {{ nombreForm.errors.email }}
                            </p>
                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-zinc-500 uppercase">Nombre</label>
                            <input
                                v-model="nombreForm.name"
                                type="text"
                                @keydown="bloquearNumeros"
                                @input="limpiarNumerosNombre"
                                placeholder="Ingresa tu nombre"
                                class="w-full mt-1 px-3 py-2.5 text-sm border border-zinc-300 rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none"
                                :class="{ 'border-red-500': nombreForm.errors.name }"
                            />
                            <p v-if="nombreForm.errors.name" class="text-red-500 text-xs font-semibold mt-1">
                                {{ nombreForm.errors.name }}
                            </p>
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button
                                type="submit"
                                :disabled="nombreForm.processing"
                                class="px-5 py-2.5 bg-amber-500 hover:bg-amber-600 text-white rounded-xl text-sm font-bold transition disabled:opacity-50"
                            >
                                {{ nombreForm.processing ? 'Guardando...' : 'Guardar datos' }}
                            </button>
                        </div>
                    </form>
                </section>

                <section v-else class="bg-white rounded-2xl border border-zinc-200 shadow-sm overflow-hidden">
                    <div class="bg-zinc-900 text-white px-5 py-4 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-lock text-amber-400"></i>
                            <h2 class="font-bold text-sm uppercase tracking-wide">Cambiar contraseña</h2>
                        </div>

                        <button
                            type="button"
                            @click="showPasswords = !showPasswords"
                            class="text-[11px] font-bold uppercase text-zinc-400 hover:text-white transition"
                        >
                            {{ showPasswords ? 'Ocultar' : 'Mostrar' }}
                        </button>
                    </div>

                    <form @submit.prevent="guardarPassword" autocomplete="off" class="p-6 space-y-4">
                        <div>
                            <label class="text-[10px] font-bold text-zinc-500 uppercase">Contraseña actual</label>
                            <input
                                v-model="passwordForm.current_password"
                                :type="showPasswords ? 'text' : 'password'"
                                autocomplete="current-password"
                                class="w-full mt-1 px-3 py-2.5 text-sm border border-zinc-300 rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none"
                                :class="{ 'border-red-500': passwordForm.errors.current_password }"
                            />
                            <p v-if="passwordForm.errors.current_password" class="text-red-500 text-xs font-semibold mt-1">
                                {{ passwordForm.errors.current_password }}
                            </p>
                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-zinc-500 uppercase">Nueva contraseña</label>
                            <input
                                v-model="passwordForm.password"
                                :type="showPasswords ? 'text' : 'password'"
                                autocomplete="new-password"
                                class="w-full mt-1 px-3 py-2.5 text-sm border border-zinc-300 rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none"
                                :class="{ 'border-red-500': passwordForm.errors.password }"
                            />
                            <p v-if="passwordForm.errors.password" class="text-red-500 text-xs font-semibold mt-1">
                                {{ passwordForm.errors.password }}
                            </p>
                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-zinc-500 uppercase">Confirmar nueva contraseña</label>
                            <input
                                v-model="passwordForm.password_confirmation"
                                :type="showPasswords ? 'text' : 'password'"
                                autocomplete="new-password"
                                class="w-full mt-1 px-3 py-2.5 text-sm border border-zinc-300 rounded-xl focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500 outline-none"
                            />
                        </div>

                        <div class="pt-2 flex justify-end">
                            <button
                                type="submit"
                                :disabled="passwordForm.processing"
                                class="px-5 py-2.5 bg-zinc-900 hover:bg-black text-white rounded-xl text-sm font-bold transition disabled:opacity-50"
                            >
                                {{ passwordForm.processing ? 'Actualizando...' : 'Actualizar contraseña' }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </main>
    </div>
</template>
