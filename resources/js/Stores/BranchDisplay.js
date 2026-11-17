import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import { useRouter } from 'vue-router'
import { useUserStore } from '@/Stores/User.js'


export const useBranchDisplayStore = defineStore('branchDisplay', () => {

    const router = useRouter()
    const userStore = useUserStore()

    const base_tree = ref(null)
    const tree = ref([])
    const flat_tree_ids = ref(null)



    // not yet implemented
    const display_mode = ref(1)
    /*
    display_mode:
    1 = expand all
    2 = contract all
    */

    const selected_item_id = ref(null)
    const content_for_newly_selected = ref(null) // avoids having to get content for newly created item (because we already have it)

    const item_ids_to_delete = ref([])
    const item_titles_to_delete = ref([])

    const new_item_title = ref(null)
    const new_item_content = ref(null)
    const new_item_error = ref(null)


    function setSelectedItemId(id, new_content = null) {
        if (new_content) content_for_newly_selected.value = new_content
        selected_item_id.value = id
        id = id ? id : ''
        router.replace('/user/' + userStore.user.username + '/trees/' + base_tree.value.slug + '/' + id)
    }

    function getTree(tree_item_id) {

        axios.get('trees/get_items/' + base_tree.value.id)
            .then(response => {
                // user exists as we have some data
                if (response.data.length) {
                    tree.value = makeTree(response.data)
                    // if we have a valid tree_item_id then we select that tree_item
                    if (response.data.some(item => item.id === tree_item_id)) {
                        selected_item_id.value = tree_item_id
                    }
                    // otherwise, if we have no tree_item_id or one that doesn't exist then
                    // make sure it is not displayed in the url and select the first tree_item in the tree
                    else {
                        router.replace('/user/' + userStore.user.username + '/trees/' + base_tree.value.slug)
                        selected_item_id.value = tree.value[0].id
                    }
                }
            })
    }



    // recursive function to make hierarchical tree of items
    function makeTree(items, parent_id = null) {
        return items
            .filter(item => item.items_id === parent_id)
            .map(item => {
                const children = makeTree(items, item.id)
                const result = {
                    id: item.id,
                    title: item.title
                }
                if (children.length > 0) result.items = children
                return result
            })
    }


    // get the first level of children of an item
    function getChildren(id) {

        const tree_copy = [...tree.value]

        while (tree_copy.length > 0) {
            const branch = tree_copy.pop()

            if (branch.id === id) {
                // no children to return
                if (!branch.items) return []

                // return the first level of children
                return branch.items.map(child => {
                    const { items, ...rest } = child
                    return rest
                })
            }

            if (branch.items) {
                // prune the tree
                tree_copy.push(...branch.items)
            }
        }
    }



    // insert a new item into the tree after it has been created
    function insertNewItem(parent_id, new_item, tree_copy = tree.value) {

        // if the item to be inserted has no parents
        if (! parent_id) {
            tree.value.push(new_item)
            return
        }

        for (const item of tree_copy) {
            if (item.id === parent_id) {
                if (!item.items) item.items = []
                item.items.push(new_item)
                return true
            }
            if (item.items) {
                const result = insertNewItem(parent_id, new_item, item.items)
                if (result) {
                    return
                }
            }
        }

        return false // parent_id not found
    }



    // update the tree with the new title
    // for some reason, this function is not necessary for the state to work, whereas insertNewItem is
    function updateEditedItem(id, new_title, items = tree.value) {

        for (const item of items) {
            if (item.id === id) {
                item.title = new_title
                return true
            }
            if (item.items) {
                const updated = updateEditedItem(id, new_title, item.items)
                if (updated) return
            }
        }

        return false
    }





    function deleteItem(item) {

        // get items (children) of the item to be deleted
        const children = findChildren(item.id)

        // start by adding the current item id to the list of ids to delete
        item_ids_to_delete.value = [item.id]

        // make flat arrays of ids and titles of items to be deleted
        getChildrenFromBranch(children)

        let delete_message = 'Are you sure that you want to delete "' + item.title

        if (item_titles_to_delete.value.length) {
            delete_message += '" and all of its children, listed below ?\n\n' + item_titles_to_delete.value.join('\n')
        }
        else delete_message += '" ?'

        // confirm, with list of item titles to be deleted
        if (!confirm(delete_message)) return false

        flat_tree_ids.value = []
        flattenTree()

        const deleted_item = flat_tree_ids.value.indexOf(item.id)

        // now we have the flattened version of the tree before the item was deleted, we can now update the tree
        tree.value = deleteChildrenFromTree(item.id)

        // if there are no items left to jump to
        if (deleted_item <= 0 && tree.value.length === 0) setSelectedItemId(null)
        // if there are no previous items to the one we deleted but there are ones in front
        else if (deleted_item <= 0 && tree.value.length > 0) setSelectedItemId(tree.value[0]["id"])
        // jump to previous item
        else setSelectedItemId(flat_tree_ids.value[deleted_item - 1])

    }


    function flattenTree(items = tree.value) {
        for (const item of items) {
            flat_tree_ids.value.push(item.id)
            if (item.items) flattenTree(item.items)
        }
    }

    // recursively find the item in tree with a given id and return items (children) of that item
    function findChildren(id, items = tree.value) {

        for (const item of items) {

            if (item.id === id) return item.items || []

            if (item.items && item.items.length > 0) {
                const result = findChildren(id, item.items)
                if (result) return result
            }
        }
        return false
    }



    // make a flat array of ids and titles of all the items in a tree
    function getChildrenFromBranch(items) {

        for (const item of items) {

            item_ids_to_delete.value.push(item.id)
            item_titles_to_delete.value.push(item.title)

            if (item.items && item.items.length > 0) {
                const result = getChildrenFromBranch(item.items)
                if (result) return result
            }
        }

    }









    // recursively find the item in tree with a given id and return items (children) of that item
    function deleteChildrenFromTree(id, new_tree = tree.value) {

        return new_tree
            .filter(item => item.id !== id)
            .map(item => {
                if (item.items) item.items = deleteChildrenFromTree(id, item.items)
                return item
            })

    }



    return {
        base_tree, tree, display_mode, selected_item_id, content_for_newly_selected, new_item_title, new_item_content, new_item_error,
        getTree, setSelectedItemId, getChildren, insertNewItem, deleteItem, deleteChildrenFromTree, updateEditedItem
    }

})