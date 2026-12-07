const storageKey = (key) => `budgetmaster:${key}`;

class LocalStorage {

    static accessToken = (value= null) => {
        if(value !== null) LocalStorage.set("accessToken", value)
        value = LocalStorage.get("accessToken")
        return value
    }
    static refreshToken = (value = null) => {
        if(value !== null) LocalStorage.set("refreshToken", value)
        value = LocalStorage.get("refreshToken")
        return value
    }


    static get = (key) => {
        return localStorage.getItem(storageKey(key))
    }
    static set = (key, value) => {
        return localStorage.setItem(storageKey(key), value)
    }

    static remove = (key) => {
        localStorage.removeItem(storageKey(key))
    }

}

export default LocalStorage
