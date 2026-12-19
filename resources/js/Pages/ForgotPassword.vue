<script setup>
import { ref, computed } from 'vue'
import { useForm, Link } from '@inertiajs/vue3'
import navSito from '@/Components/Nav.vue'
import Toast from 'primevue/toast'
import { useToast } from 'primevue/usetoast'

const props = defineProps({
  canalesConfigurados: {
    type: Object,
    default: () => ({ correo: true, whatsapp: false, sms: false }),
  },
})

const toast = useToast()
const paso = ref(1)
const showPassword = ref(false)

const requestForm = useForm({
  email: '',
  telefono: '',
  canal: 'correo',
})

const resetForm = useForm({
  email: '',
  telefono: '',
  codigo: '',
  password: '',
  password_confirmation: '',
})

const esTelefono = computed(() => requestForm.canal === 'whatsapp' || requestForm.canal === 'sms')

const seleccionarCanal = (canal) => {
  requestForm.canal = canal
  requestForm.clearErrors()
}

const subtituloPaso1 = computed(() => {
  if (requestForm.canal === 'whatsapp') {
    return 'Ingresa el teléfono al cual necesitas que llegue el código por WhatsApp y el correo de tu cuenta'
  }
  if (requestForm.canal === 'sms') {
    return 'Ingresa el teléfono al cual necesitas que llegue el código por SMS y el correo de tu cuenta'
  }
  return 'Ingresa el correo de tu cuenta (administrador o barista) para recibir un código de recuperación'
})

const enviarCodigo = () => {
  requestForm.post('/forgot-password', {
    preserveScroll: true,
    onSuccess: (page) => {
      resetForm.email = requestForm.email
      resetForm.telefono = esTelefono.value ? requestForm.telefono : ''
      paso.value = 2
      toast.add({
        severity: 'success',
        summary: 'Mensaje enviado',
        detail: page.props.flash?.success || 'Enviamos el código de recuperación.',
        life: 5000,
      })
    },
    onError: (errors) => {
      const firstError = Object.values(errors)[0]
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: firstError || 'No se pudo enviar el código',
        life: 5000,
      })
    },
  })
}

const cambiarContrasena = () => {
  resetForm.post('/reset-password', {
    preserveScroll: true,
    onError: (errors) => {
      const firstError = Object.values(errors)[0]
      toast.add({
        severity: 'error',
        summary: 'Error',
        detail: firstError || 'Verifica el código y las contraseñas',
        life: 5000,
      })
    },
  })
}
</script>

<template>
  <Toast />

  <div class="min-h-screen flex flex-col bg-gradient-to-br from-gray-100 to-gray-200">
    <navSito />

    <div class="flex flex-1 items-center justify-center px-4 py-12">
      <div class="w-full max-w-md p-8 bg-white rounded-3xl shadow-2xl border border-gray-100">
        <div class="text-center mb-6">
          <h1 class="text-2xl font-black text-gray-900 tracking-tight">
            Recuperar Contraseña
          </h1>
          <p class="text-sm text-gray-500 mt-1">
            {{
              paso === 1
                ? subtituloPaso1
                : 'Ingresa el código recibido y define tu nueva contraseña'
            }}
          </p>
        </div>

        <form v-if="paso === 1" @submit.prevent="enviarCodigo" class="space-y-4">
          <div>
            <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
              Enviar recuperación por
            </label>
            <div class="grid grid-cols-3 gap-2">
              <button
                type="button"
                @click="seleccionarCanal('correo')"
                class="py-2.5 px-2 rounded-xl border text-xs font-bold transition"
                :class="
                  requestForm.canal === 'correo'
                    ? 'bg-zinc-900 text-white border-zinc-900'
                    : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100'
                "
              >
                Correo
              </button>

              <!---
              <button
                type="button"
                @click="seleccionarCanal('whatsapp')"
                class="py-2.5 px-2 rounded-xl border text-xs font-bold transition"
                :class="
                  requestForm.canal === 'whatsapp'
                    ? 'bg-emerald-600 text-white border-emerald-600'
                    : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100'
                "
              >
                WhatsApp
              </button>
              <button
                type="button"
                @click="seleccionarCanal('sms')"
                class="py-2.5 px-2 rounded-xl border text-xs font-bold transition"
                :class="
                  requestForm.canal === 'sms'
                    ? 'bg-sky-600 text-white border-sky-600'
                    : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100'
                "
              >
                SMS
              </button>
              ---->
            </div>
            <p v-if="requestForm.errors.canal" class="text-red-500 text-xs mt-1.5">
              {{ requestForm.errors.canal }}
            </p>
          </div>

          <div v-if="!esTelefono">
            <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
              Correo electrónico (administrador o barista)
            </label>
            <input
              v-model="requestForm.email"
              type="email"
              placeholder="correo@gmail.com"
              class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition"
              :class="{ 'border-red-500': requestForm.errors.email }"
            />
            <p v-if="requestForm.errors.email" class="text-red-500 text-xs mt-1">
              {{ requestForm.errors.email }}
            </p>
          </div>

          <div v-else class="space-y-4">
            <div>
              <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
                Teléfono para recibir el código ({{ requestForm.canal === 'whatsapp' ? 'WhatsApp' : 'SMS' }})
              </label>
              <input
                v-model="requestForm.telefono"
                type="tel"
                placeholder="Ej: +56912345678"
                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition"
                :class="{ 'border-red-500': requestForm.errors.telefono }"
              />
              <p v-if="requestForm.errors.telefono" class="text-red-500 text-xs mt-1">
                {{ requestForm.errors.telefono }}
              </p>
            </div>

            <div>
              <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
                Correo de tu cuenta (administrador o barista)
              </label>
              <input
                v-model="requestForm.email"
                type="email"
                placeholder="correo@gmail.com"
                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition"
                :class="{ 'border-red-500': requestForm.errors.email }"
              />
              <p v-if="requestForm.errors.email" class="text-red-500 text-xs mt-1">
                {{ requestForm.errors.email }}
              </p>
            </div>
          </div>

          <button
            type="submit"
            :disabled="requestForm.processing"
            class="w-full bg-zinc-900 hover:bg-black text-white py-3 rounded-xl font-bold transition-transform active:scale-[0.98] disabled:opacity-50"
          >
            {{ requestForm.processing ? 'Enviando...' : 'Enviar código de recuperación' }}
          </button>

          <button
            type="button"
            @click="paso = 2"
            class="w-full text-xs font-semibold text-zinc-500 hover:text-zinc-900 py-1 transition"
          >
            Ya tengo un código de verificación
          </button>
        </form>

        <form v-else @submit.prevent="cambiarContrasena" class="space-y-4">
          <div>
            <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
              Correo electrónico
            </label>
            <input
              v-model="resetForm.email"
              type="email"
              placeholder="correo@gmail.com"
              class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition"
              :class="{ 'border-red-500': resetForm.errors.email }"
            />
            <p v-if="resetForm.errors.email" class="text-red-500 text-xs mt-1">
              {{ resetForm.errors.email }}
            </p>
          </div>

          <div v-if="esTelefono">
            <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
              Teléfono
            </label>
            <input
              v-model="resetForm.telefono"
              type="tel"
              placeholder="Ej: +56912345678"
              class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition"
              :class="{ 'border-red-500': resetForm.errors.telefono }"
            />
            <p v-if="resetForm.errors.telefono" class="text-red-500 text-xs mt-1">
              {{ resetForm.errors.telefono }}
            </p>
          </div>

          <div>
            <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
              Código de 6 dígitos
            </label>
            <input
              v-model="resetForm.codigo"
              type="text"
              maxlength="6"
              placeholder="Ej: 123456"
              class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition tracking-widest font-bold text-center text-lg"
              :class="{ 'border-red-500': resetForm.errors.codigo }"
            />
            <p v-if="resetForm.errors.codigo" class="text-red-500 text-xs mt-1">
              {{ resetForm.errors.codigo }}
            </p>
          </div>

          <div>
            <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
              Nueva contraseña
            </label>
            <div class="relative">
              <input
                v-model="resetForm.password"
                :type="showPassword ? 'text' : 'password'"
                class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition pr-16"
                :class="{ 'border-red-500': resetForm.errors.password }"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-4 top-1/2 -translate-y-1/2 text-gray-400 hover:text-black font-bold text-[10px] uppercase tracking-wider"
              >
                {{ showPassword ? 'Ocultar' : 'Ver' }}
              </button>
            </div>
            <p v-if="resetForm.errors.password" class="text-red-500 text-xs mt-1">
              {{ resetForm.errors.password }}
            </p>
          </div>

          <div>
            <label class="block mb-1.5 text-xs font-bold text-gray-500 uppercase">
              Confirmar nueva contraseña
            </label>
            <input
              v-model="resetForm.password_confirmation"
              :type="showPassword ? 'text' : 'password'"
              class="w-full px-4 py-3 rounded-xl border border-gray-200 focus:border-black focus:ring-2 focus:ring-black/10 outline-none transition"
            />
          </div>

          <button
            type="submit"
            :disabled="resetForm.processing"
            class="w-full bg-zinc-900 hover:bg-black text-white py-3 rounded-xl font-bold transition-transform active:scale-[0.98] disabled:opacity-50"
          >
            {{ resetForm.processing ? 'Actualizando...' : 'Cambiar contraseña' }}
          </button>

          <button
            type="button"
            @click="paso = 1"
            class="w-full text-xs font-semibold text-zinc-500 hover:text-zinc-900 py-1 transition"
          >
            ← Solicitar un nuevo código
          </button>
        </form>

        <div class="mt-6 pt-4 border-t border-gray-100 text-center">
          <Link
            href="/"
            class="text-xs font-semibold text-zinc-500 hover:text-zinc-900 transition"
          >
            Volver al inicio de sesión
          </Link>
        </div>
      </div>
    </div>
  </div>
</template>
