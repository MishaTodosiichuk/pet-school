import {ContactResponse, FeedbackFormType} from "@/modules/contact/types";
import axios from "axios";

export const apiContact = {
    getContact() {
        return axios.get<ContactResponse>(`/api/get-contact-info`)
    },

    sendFeedback(formData: FeedbackFormType) {
        return axios.post(`/api/contact-feedback`, formData)
    }
}

