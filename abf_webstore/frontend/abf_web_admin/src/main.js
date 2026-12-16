import { createApp } from 'vue'
import App from './App.vue'
import { installAuthInterceptor } from './services/http'
import './style.css'

installAuthInterceptor()

createApp(App).mount('#app')
