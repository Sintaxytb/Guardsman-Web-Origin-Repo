
import axios from "@axios";
import { App } from "vue";

export default function (app: App) {
  const globalProperties = app.config.globalProperties;

  app.mixin({
    methods: {
      $useAvatar: async (userId: number) => {
        try {
          const thumbnail = (await axios.get(`thumbnail/${userId}`)).data.data[0];

          if (thumbnail?.state == "Pending") {
            await new Promise((resolve) => setTimeout(resolve, 2000))
            return globalProperties.$useAvatar(userId);
          }

          return thumbnail?.imageUrl ?? "";
        } catch (error) {
          // the panel works without the picture
          return "";
        }
      },

      $sleep: async (time: number) => {
        return await new Promise((resolve) => { setTimeout(resolve, time) })
      },
    }
  })
}
