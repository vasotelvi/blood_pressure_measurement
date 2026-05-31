import { boot } from 'quasar/wrappers'
import axios from 'axios'

export default boot(({ app }) => {
  axios.defaults.baseURL = process.env.DEV
    ? ''
    : 'https://api.heart-diary.top'
})
